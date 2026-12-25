<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class AssessmentFormExport
{
    private const WORD_NAMESPACE = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const TABLE_ROWS = [
        'A' => ['averageRow' => 2, 'averageCell' => 6, 'itemRows' => [3, 4, 5, 6, 7]],
        'B' => ['averageRow' => 9, 'averageCell' => 6, 'itemRows' => [9]],
        'C' => ['averageRow' => 11, 'averageCell' => 6, 'itemRows' => [11]],
        'D' => ['averageRow' => 13, 'averageCell' => 7, 'itemRows' => [14, 15, 16, 17, 18, 19]],
    ];

    private const TOTAL_ROW = 20;

    private const NOTE_LINE_LENGTH = 80;

    private const NOTE_TAB_POSITION = '10020';

    private DOMXPath $xpath;

    private function __construct(
        private readonly object $student,
        private readonly object $industryGrade,
        private readonly object $schoolGrade,
    ) {}

    public static function forPlacement(int $placementId): ?self
    {
        $student = DB::table('pkl_placements')
            ->join('student_profiles', 'student_profiles.id', '=', 'pkl_placements.student_profile_id')
            ->join('people', 'people.id', '=', 'student_profiles.person_id')
            ->join('pkl_places', 'pkl_places.id', '=', 'pkl_placements.pkl_place_id')
            ->leftJoin('student_enrollments', 'student_enrollments.id', '=', 'pkl_placements.student_enrollment_id')
            ->leftJoin('classes', 'classes.id', '=', 'student_enrollments.class_id')
            ->leftJoin('departments', 'departments.id', '=', 'classes.department_id')
            ->where('pkl_placements.id', $placementId)
            ->first([
                'pkl_placements.id',
                'pkl_placements.school_mentor_id',
                'pkl_placements.industry_mentor_id',
                'student_profiles.student_number',
                'people.first_name',
                'people.middle_name',
                'people.last_name',
                'classes.name as class_name',
                'departments.name as major_name',
                'pkl_places.name as place_name',
            ]);

        if (! $student) {
            return null;
        }

        $grades = DB::table('pkl_grades')
            ->join('pkl_mentors', 'pkl_mentors.id', '=', 'pkl_grades.pkl_mentor_id')
            ->leftJoin('people as mentor_people', 'mentor_people.id', '=', 'pkl_mentors.person_id')
            ->leftJoin('teacher_profiles', 'teacher_profiles.id', '=', 'pkl_mentors.teacher_profile_id')
            ->leftJoin('people as teacher_people', 'teacher_people.id', '=', 'teacher_profiles.person_id')
            ->where('pkl_grades.pkl_placement_id', $placementId)
            ->whereIn('pkl_grades.pkl_mentor_id', array_filter([$student->industry_mentor_id, $student->school_mentor_id]))
            ->where('pkl_grades.status', 'published')
            ->orderByDesc('pkl_grades.published_at')
            ->get([
                'pkl_mentors.mentor_type',
                'pkl_grades.scores',
                'pkl_grades.feedback',
                'pkl_grades.published_at',
                'mentor_people.first_name as mentor_first_name',
                'mentor_people.middle_name as mentor_middle_name',
                'mentor_people.last_name as mentor_last_name',
                'teacher_people.first_name as teacher_first_name',
                'teacher_people.middle_name as teacher_middle_name',
                'teacher_people.last_name as teacher_last_name',
            ])
            ->map(function (object $grade): object {
                $grade->scores = json_decode($grade->scores ?? '[]', true) ?: [];
                $grade->mentor_name = trim(implode(' ', array_filter([
                    $grade->mentor_first_name ?: $grade->teacher_first_name,
                    $grade->mentor_middle_name ?: $grade->teacher_middle_name,
                    $grade->mentor_last_name ?: $grade->teacher_last_name,
                ])));

                return $grade;
            });
        $industryGrade = $grades->first(fn (object $grade): bool => $grade->mentor_type === 'industry'
            && AssessmentRubric::isComplete('industry', $grade->scores));
        $schoolGrade = $grades->first(fn (object $grade): bool => $grade->mentor_type === 'school'
            && AssessmentRubric::isComplete('school', $grade->scores));

        if (! $industryGrade || ! $schoolGrade) {
            return null;
        }

        $student->name = trim(implode(' ', array_filter([$student->first_name, $student->middle_name, $student->last_name])));

        return new self($student, $industryGrade, $schoolGrade);
    }

    public function finalScore(): float
    {
        return AssessmentRubric::finalScore($this->industryGrade->scores, $this->schoolGrade->scores);
    }

    public function filename(): string
    {
        return 'Form-Penilaian-PKL-'.Str::slug($this->student->student_number.' '.$this->student->name).'.docx';
    }

    public function download(): BinaryFileResponse
    {
        return response()->download($this->build(), $this->filename())->deleteFileAfterSend();
    }

    private function build(): string
    {
        $template = resource_path('templates/form-penilaian-pkl.docx');
        if (! is_file($template)) {
            throw new RuntimeException('Template formulir penilaian PKL tidak ditemukan.');
        }

        $path = tempnam(sys_get_temp_dir(), 'form-pkl');
        if ($path === false || ! copy($template, $path)) {
            throw new RuntimeException('Salinan formulir penilaian PKL gagal dibuat.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            unlink($path);
            throw new RuntimeException('Template formulir penilaian PKL tidak dapat dibuka.');
        }

        try {
            $xml = $zip->getFromName('word/document.xml');
            $document = new DOMDocument;
            $document->preserveWhiteSpace = true;
            if ($xml === false || ! $document->loadXML($xml)) {
                throw new RuntimeException('Dokumen template formulir penilaian PKL tidak valid.');
            }

            $this->xpath = new DOMXPath($document);
            $this->xpath->registerNamespace('w', self::WORD_NAMESPACE);
            $this->fillIdentity();
            $this->fillTable();
            $this->fillNote();

            if (! $zip->addFromString('word/document.xml', $document->saveXML())) {
                throw new RuntimeException('Formulir penilaian PKL gagal diisi.');
            }
        } catch (Throwable $exception) {
            $zip->close();
            unlink($path);
            throw $exception;
        }

        if (! $zip->close()) {
            unlink($path);
            throw new RuntimeException('Formulir penilaian PKL gagal disimpan.');
        }

        return $path;
    }

    private function fillIdentity(): void
    {
        $values = [
            'NAMA SISWA' => $this->student->name,
            'KELAS' => $this->student->class_name,
            'PROGRAM KEAHLIAN' => $this->student->major_name,
            'NAMA PEMBINA SEKOLAH' => $this->schoolGrade->mentor_name,
            'NAMA PEMBINA DUDI' => $this->industryGrade->mentor_name,
            'TEMPAT DUDI' => $this->student->place_name,
        ];

        foreach ($this->xpath->query('/w:document/w:body/w:p') as $paragraph) {
            if (! $paragraph instanceof DOMElement) {
                continue;
            }

            $label = Str::of($this->textOf($paragraph))->before(':')->squish()->toString();
            $value = $values[$label] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $runs = $this->xpath->query('w:r', $paragraph);
            $lineRun = $runs->item($runs->length - 1);
            $paragraph->insertBefore($this->textRun($paragraph->ownerDocument, $value, true), $lineRun);
        }
    }

    private function fillTable(): void
    {
        $rows = $this->xpath->query('/w:document/w:body/w:tbl[1]/w:tr');
        $scores = $this->industryGrade->scores + $this->schoolGrade->scores;

        foreach (self::TABLE_ROWS as $section => $layout) {
            $keys = array_keys(AssessmentRubric::SECTIONS[$section]['items']);
            foreach ($layout['itemRows'] as $index => $rowNumber) {
                $cells = $this->xpath->query('w:tc', $rows->item($rowNumber));
                $key = $keys[$index];
                $itemScore = AssessmentRubric::itemScore($scores, $key);
                $criteriaIndex = array_search(AssessmentRubric::criteria($itemScore), AssessmentRubric::CRITERIA, true);
                $this->writeCell($cells->item(2 + $criteriaIndex), '√');

                if (is_array($scores[$key])) {
                    foreach ($scores[$key] as $examiner => $examinerScore) {
                        $this->writeCell($cells->item(5 + $examiner), AssessmentRubric::format((float) $examinerScore));
                    }
                    $this->writeCell($cells->item(5 + AssessmentRubric::EXAMINERS), AssessmentRubric::format($itemScore));
                } else {
                    $this->writeCell($cells->item(5), AssessmentRubric::format($itemScore));
                }
            }

            $averageCells = $this->xpath->query('w:tc', $rows->item($layout['averageRow']));
            $this->writeCell($averageCells->item($layout['averageCell']), AssessmentRubric::format(AssessmentRubric::sectionAverage($scores, $section)));
        }

        $totalCells = $this->xpath->query('w:tc', $rows->item(self::TOTAL_ROW));
        $this->writeCell($totalCells->item(1), AssessmentRubric::format($this->finalScore()), true);
    }

    private function fillNote(): void
    {
        $note = trim((string) $this->industryGrade->feedback);
        if ($note === '') {
            return;
        }

        $heading = null;
        foreach ($this->xpath->query('/w:document/w:body/w:p') as $paragraph) {
            if ($paragraph instanceof DOMElement && str_starts_with(Str::squish($this->textOf($paragraph)), 'CATATAN DARI PIHAK INDUSTRI')) {
                $heading = $paragraph;
                break;
            }
        }
        if (! $heading) {
            return;
        }

        $noteLines = [];
        $sibling = $heading->nextSibling;
        while ($sibling instanceof DOMElement
            && $sibling->localName === 'p'
            && trim($this->textOf($sibling)) === ''
            && $this->xpath->query('w:r/w:tab', $sibling)->length > 0) {
            $noteLines[] = $sibling;
            $sibling = $sibling->nextSibling;
        }
        if ($noteLines === []) {
            return;
        }

        $lines = collect(preg_split('/\R/u', $note))
            ->flatMap(fn (string $line): array => explode("\n", wordwrap(Str::squish($line), self::NOTE_LINE_LENGTH, "\n", true)))
            ->values();
        $overflow = $lines->slice(count($noteLines))->all();

        foreach (array_slice($lines->all(), 0, count($noteLines)) as $index => $line) {
            $paragraph = $noteLines[$index];
            $document = $paragraph->ownerDocument;
            foreach (iterator_to_array($this->xpath->query('w:r', $paragraph)) as $run) {
                $paragraph->removeChild($run);
            }

            $this->addRightTabStop($paragraph);
            $paragraph->appendChild($this->textRun($document, $line, true));
            if ($index === count($noteLines) - 1) {
                foreach ($overflow as $extraLine) {
                    $break = $document->createElementNS(self::WORD_NAMESPACE, 'w:r');
                    $break->appendChild($document->createElementNS(self::WORD_NAMESPACE, 'w:br'));
                    $paragraph->appendChild($break);
                    $paragraph->appendChild($this->textRun($document, $extraLine, true));
                }
            }

            $tab = $this->textRun($document, '', true);
            $tab->replaceChild($document->createElementNS(self::WORD_NAMESPACE, 'w:tab'), $tab->lastChild);
            $paragraph->appendChild($tab);
        }
    }

    private function addRightTabStop(DOMElement $paragraph): void
    {
        $document = $paragraph->ownerDocument;
        $properties = $this->xpath->query('w:pPr', $paragraph)->item(0);
        if ($properties === null || $this->xpath->query('w:tabs', $properties)->length > 0) {
            return;
        }

        $tabs = $document->createElementNS(self::WORD_NAMESPACE, 'w:tabs');
        $tab = $document->createElementNS(self::WORD_NAMESPACE, 'w:tab');
        $tab->setAttributeNS(self::WORD_NAMESPACE, 'w:val', 'right');
        $tab->setAttributeNS(self::WORD_NAMESPACE, 'w:pos', self::NOTE_TAB_POSITION);
        $tabs->appendChild($tab);
        $style = $this->xpath->query('w:pStyle', $properties)->item(0);
        $properties->insertBefore($tabs, $style?->nextSibling ?? $properties->firstChild);
    }

    private function writeCell(DOMElement $cell, string $text, bool $bold = false): void
    {
        $paragraph = $this->xpath->query('w:p', $cell)->item(0);
        $document = $cell->ownerDocument;
        $properties = $this->xpath->query('w:pPr', $paragraph)->item(0);
        if ($properties === null) {
            $properties = $document->createElementNS(self::WORD_NAMESPACE, 'w:pPr');
            $paragraph->insertBefore($properties, $paragraph->firstChild);
        }

        $alignment = $document->createElementNS(self::WORD_NAMESPACE, 'w:jc');
        $alignment->setAttributeNS(self::WORD_NAMESPACE, 'w:val', 'center');
        $properties->appendChild($alignment);
        $run = $this->textRun($document, $text, false, $bold);
        $size = $document->createElementNS(self::WORD_NAMESPACE, 'w:sz');
        $size->setAttributeNS(self::WORD_NAMESPACE, 'w:val', '24');
        $run->firstChild->appendChild($size);
        $paragraph->appendChild($run);
    }

    private function textRun(DOMDocument $document, string $text, bool $dotted = false, bool $bold = false): DOMElement
    {
        $run = $document->createElementNS(self::WORD_NAMESPACE, 'w:r');
        $properties = $document->createElementNS(self::WORD_NAMESPACE, 'w:rPr');
        if ($bold) {
            $properties->appendChild($document->createElementNS(self::WORD_NAMESPACE, 'w:b'));
        }
        if ($dotted) {
            $underline = $document->createElementNS(self::WORD_NAMESPACE, 'w:u');
            $underline->setAttributeNS(self::WORD_NAMESPACE, 'w:val', 'dotted');
            $properties->appendChild($underline);
        }
        $run->appendChild($properties);
        $textElement = $document->createElementNS(self::WORD_NAMESPACE, 'w:t');
        $textElement->setAttribute('xml:space', 'preserve');
        $textElement->appendChild($document->createTextNode($text));
        $run->appendChild($textElement);

        return $run;
    }

    private function textOf(DOMElement $paragraph): string
    {
        $text = '';
        foreach ($this->xpath->query('.//w:t', $paragraph) as $node) {
            $text .= $node->textContent;
        }

        return $text;
    }
}
