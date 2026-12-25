<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Demo data can only be seeded in local and testing environments.');
        }

        $this->call(RoleAccountSeeder::class);

        $now = now();
        $today = $now->toDateString();
        $yearStart = $now->month >= 7
            ? $now->copy()->startOfYear()->addMonths(6)
            : $now->copy()->subYear()->startOfYear()->addMonths(6);
        $yearEnd = $yearStart->copy()->addYear()->subDay();
        $schoolYear = $yearStart->format('Y').'/'.$yearEnd->format('Y');
        $adminId = (int) DB::table('users')->where('email', 'administrator@sintesadigital.test')->value('id');
        $teacherUserId = (int) DB::table('users')->where('email', 'teacher@sintesadigital.test')->value('id');
        $counselorUserId = (int) DB::table('users')->where('email', 'counselor@sintesadigital.test')->value('id');
        $studentUserId = (int) DB::table('users')->where('email', 'student@sintesadigital.test')->value('id');
        $staffUserId = (int) DB::table('users')->where('email', 'staff@sintesadigital.test')->value('id');
        $guardianUserId = (int) DB::table('users')->where('email', 'guardian@sintesadigital.test')->value('id');
        $industryMentorUserId = (int) DB::table('users')->where('email', 'industry-mentor@sintesadigital.test')->value('id');

        foreach (config('modules.domains') as $moduleKey => $definition) {
            if ($moduleKey === 'system') {
                continue;
            }

            $moduleId = DB::table('modules')->where('module_key', $moduleKey)->value('id');
            if ($moduleId) {
                DB::table('school_modules')->updateOrInsert(
                    ['module_id' => $moduleId],
                    ['is_enabled' => true, 'activated_at' => $now, 'updated_at' => $now],
                );
            }
        }

        if (! DB::table('school_profile')->exists()) {
            DB::table('school_profile')->insert([
                'name' => 'SMA Contoh Sintesa',
                'npsn' => '99990001',
                'education_level' => 'SMA',
                'address' => 'Jl. Pendidikan No. 1, Kota Contoh',
                'phone' => '0215550101',
                'email' => 'sekolah@sintesadigital.test',
                'website' => 'https://sintesadigital.test',
                'principal_name' => 'Budi Santoso',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $adminPersonId = $this->person('administrator@sintesadigital.test', [
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'gender' => 'Laki-laki',
        ]);
        $teacherPersonId = $this->person('teacher@sintesadigital.test', [
            'first_name' => 'Ayu',
            'last_name' => 'Pratama',
            'gender' => 'Perempuan',
        ]);
        $counselorPersonId = $this->person('counselor@sintesadigital.test', [
            'first_name' => 'Dian',
            'last_name' => 'Konselor',
            'gender' => 'Perempuan',
        ]);
        $studentPersonId = $this->person('student@sintesadigital.test', [
            'first_name' => 'Nadia',
            'last_name' => 'Putri',
            'gender' => 'Perempuan',
        ]);
        $guardianPersonId = $this->person('guardian@sintesadigital.test', [
            'first_name' => 'Dewi',
            'last_name' => 'Putri',
            'gender' => 'Perempuan',
        ]);
        $staffPersonId = $this->person('staff@sintesadigital.test', [
            'first_name' => 'Rina',
            'last_name' => 'Lestari',
            'gender' => 'Perempuan',
        ]);
        $industryMentorPersonId = $this->person('industry-mentor@sintesadigital.test', [
            'first_name' => 'Siti',
            'last_name' => 'Pembimbing',
            'gender' => 'Perempuan',
        ]);

        foreach ([
            [$adminId, $adminPersonId],
            [$teacherUserId, $teacherPersonId],
            [$counselorUserId, $counselorPersonId],
            [$studentUserId, $studentPersonId],
            [$staffUserId, $staffPersonId],
            [$guardianUserId, $guardianPersonId],
            [$industryMentorUserId, $industryMentorPersonId],
        ] as [$userId, $personId]) {
            DB::table('users')
                ->where('id', $userId)
                ->whereNull('person_id')
                ->update(['person_id' => $personId, 'updated_at' => $now]);
        }

        $this->upsert('admin_profiles', ['person_id' => $adminPersonId], [
            'admin_number' => 'DEMO-ADM-001',
            'employment_status' => 'active',
        ]);
        $teacherId = $this->upsert('teacher_profiles', ['person_id' => $teacherPersonId], [
            'employee_number' => 'DEMO-GRU-001',
            'teacher_registration_number' => 'DEMO-NRG-001',
            'employment_status' => 'active',
        ]);
        $counselorTeacherId = $this->upsert('teacher_profiles', ['person_id' => $counselorPersonId], [
            'employee_number' => 'DEMO-BK-001',
            'teacher_registration_number' => 'DEMO-BK-NRG-001',
            'employment_status' => 'active',
        ]);
        $studentId = $this->upsert('student_profiles', ['person_id' => $studentPersonId], [
            'student_number' => 'DEMO-SIS-001',
            'national_student_number' => '9990000001',
            'admission_date' => $yearStart->toDateString(),
            'status' => 'active',
        ]);
        $guardianId = $this->upsert('guardians', ['person_id' => $guardianPersonId], [
            'occupation' => 'Wiraswasta',
        ]);
        $staffId = $this->upsert('staff_profiles', ['person_id' => $staffPersonId], [
            'staff_number' => 'DEMO-STF-001',
            'employment_status' => 'active',
        ]);

        $roleIds = DB::table('roles')->whereIn('name', ['Administrator', 'Teacher', 'Counselor', 'Student', 'Staff', 'Guardian'])
            ->pluck('id', 'name');
        foreach ([
            [$adminId, 'Administrator'],
            [$teacherUserId, 'Teacher'],
            [$counselorUserId, 'Counselor'],
            [$studentUserId, 'Student'],
            [$staffUserId, 'Staff'],
            [$guardianUserId, 'Guardian'],
        ] as [$userId, $roleName]) {
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $userId, 'role_id' => $roleIds[$roleName]],
                ['assigned_by' => $adminId, 'created_at' => $now, 'updated_at' => $now],
            );
        }

        $yearId = $this->upsert('academic_years', ['name' => $schoolYear], [
            'starts_on' => $yearStart->toDateString(),
            'ends_on' => $yearEnd->toDateString(),
            'status' => 'active',
        ]);
        $semesterId = $this->upsert('semesters', ['academic_year_id' => $yearId, 'name' => 'Semester Genap'], [
            'starts_on' => $yearStart->copy()->addMonths(6)->toDateString(),
            'ends_on' => $yearEnd->toDateString(),
            'status' => 'active',
        ]);
        $departmentId = $this->upsert('departments', ['code' => 'DEMO-RPL'], [
            'name' => 'Rekayasa Perangkat Lunak',
            'description' => 'Program keahlian contoh untuk pengujian.',
            'is_active' => true,
        ]);
        $gradeId = $this->upsert('grade_levels', ['code' => 'DEMO-XI'], [
            'name' => 'Kelas XI',
            'education_stage' => 'SMA',
            'sort_order' => 11,
        ]);
        $classId = $this->upsert('classes', ['academic_year_id' => $yearId, 'name' => 'XI RPL 1'], [
            'grade_level_id' => $gradeId,
            'department_id' => $departmentId,
            'capacity' => 32,
            'status' => 'active',
        ]);
        $enrollmentId = $this->upsert('student_enrollments', ['student_profile_id' => $studentId, 'class_id' => $classId], [
            'starts_on' => $yearStart->toDateString(),
            'status' => 'active',
        ]);
        $subjectId = $this->upsert('subjects', ['code' => 'DEMO-MTK'], [
            'department_id' => $departmentId,
            'name' => 'Matematika',
            'description' => 'Mata pelajaran contoh untuk pengujian.',
            'is_active' => true,
        ]);
        $roomId = $this->upsert('rooms', ['code' => 'DEMO-R-01'], [
            'name' => 'Ruang Contoh 01',
            'capacity' => 32,
            'room_type' => 'classroom',
            'description' => 'Ruang contoh untuk jadwal dan ujian.',
            'is_active' => true,
        ]);
        $this->upsert('homeroom_assignments', ['class_id' => $classId, 'starts_on' => $yearStart->toDateString()], [
            'teacher_profile_id' => $teacherId,
            'status' => 'active',
        ]);
        $teachingAssignmentId = $this->upsert('teaching_assignments', [
            'teacher_profile_id' => $teacherId,
            'subject_id' => $subjectId,
            'class_id' => $classId,
            'starts_on' => $yearStart->toDateString(),
        ], ['status' => 'active']);
        $this->upsert('staff_assignments', ['staff_profile_id' => $staffId, 'title' => 'Operator sekolah'], [
            'department_id' => $departmentId,
            'description' => 'Penugasan staf contoh.',
            'starts_on' => $yearStart->toDateString(),
            'status' => 'active',
        ]);
        DB::table('student_guardians')->updateOrInsert(
            ['student_profile_id' => $studentId, 'guardian_id' => $guardianId],
            [
                'relationship' => 'Ibu',
                'is_primary' => true,
                'can_receive_notifications' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        $sampleFileId = $this->sampleDocument($adminId);

        $cycleId = $this->upsert('admission_cycles', ['name' => 'SPMB Demo '.$schoolYear], [
            'opens_on' => $now->copy()->subMonth()->toDateString(),
            'closes_on' => $now->copy()->addMonths(2)->toDateString(),
            'status' => 'open',
            'description' => 'Siklus penerimaan untuk pengujian alur SPMB.',
        ]);
        $periodId = $this->upsert('admission_periods', ['admission_cycle_id' => $cycleId, 'name' => 'Gelombang Demo'], [
            'opens_on' => $now->copy()->subMonth()->toDateString(),
            'closes_on' => $now->copy()->addMonth()->toDateString(),
            'discount_description' => 'Potongan biaya pendaftaran contoh.',
            'status' => 'open',
        ]);
        $pathId = $this->upsert('admission_paths', ['name' => 'Jalur Reguler Demo'], [
            'description' => 'Jalur reguler untuk data uji.',
            'is_active' => true,
        ]);
        $programId = $this->upsert('admission_programs', [
            'admission_cycle_id' => $cycleId,
            'department_id' => $departmentId,
        ], ['quota' => 32, 'is_active' => true]);
        $applicantPersonId = $this->person('calon.siswa@sintesadigital.test', [
            'first_name' => 'Raka',
            'last_name' => 'Wijaya',
            'gender' => 'Laki-laki',
        ]);
        $applicantId = $this->upsert('admission_applicants', ['person_id' => $applicantPersonId], [
            'previous_school_name' => 'SMP Contoh',
        ]);
        $applicationId = $this->upsert('admission_applications', ['registration_number' => 'DEMO-SPMB-001'], [
            'admission_applicant_id' => $applicantId,
            'admission_cycle_id' => $cycleId,
            'admission_period_id' => $periodId,
            'admission_program_id' => $programId,
            'admission_path_id' => $pathId,
            'applied_on' => $today,
            'status' => 'submitted',
            'applicant_snapshot' => json_encode([
                'name' => 'Raka Wijaya',
                'email' => 'calon.siswa@sintesadigital.test',
                'school' => 'SMP Contoh',
            ], JSON_THROW_ON_ERROR),
        ]);
        $committeeId = $this->upsert('admission_committee_members', [
            'admission_cycle_id' => $cycleId,
            'user_id' => $adminId,
        ], ['role_title' => 'Panitia SPMB', 'assignment_area' => 'Verifikasi berkas', 'is_active' => true]);
        DB::table('admission_application_guardians')->updateOrInsert(
            ['admission_application_id' => $applicationId, 'relationship' => 'Orang tua'],
            [
                'guardian_id' => $guardianId,
                'name_snapshot' => 'Dewi Putri',
                'phone_snapshot' => '081234567890',
                'occupation_snapshot' => 'Wiraswasta',
                'address_snapshot' => 'Jl. Contoh No. 10',
                'is_primary' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
        $applicationDocumentId = $this->upsert('admission_application_documents', [
            'admission_application_id' => $applicationId,
            'document_type' => 'Ijazah',
        ], [
            'file_asset_id' => $sampleFileId,
            'status' => 'submitted',
            'notes' => 'Berkas contoh untuk pengujian.',
            'submitted_at' => $now,
        ]);
        $this->upsert('admission_verifications', [
            'admission_application_id' => $applicationId,
            'admission_committee_member_id' => $committeeId,
        ], [
            'admission_application_document_id' => $applicationDocumentId,
            'status' => 'needs_revision',
            'notes' => 'Periksa kembali dokumen contoh.',
            'verified_at' => $now,
        ]);
        $this->upsert('admission_fee_summaries', ['admission_application_id' => $applicationId], [
            'tuition_discount_percent' => 10,
            'minimum_reenrollment_amount' => 500000,
            'reenrollment_status' => 'pending',
            'uniform_status' => 'unpaid',
        ]);
        $paymentId = $this->upsert('admission_payments', ['receipt_number' => 'DEMO-KWT-001'], [
            'admission_application_id' => $applicationId,
            'transaction_type' => 'payment',
            'total_amount' => 250000,
            'payment_method' => 'cash',
            'paid_on' => $today,
            'received_by_user_id' => $adminId,
            'receiver_name_snapshot' => 'Administrator SintesaDigital',
            'notes' => 'Transaksi contoh.',
        ]);
        $this->upsert('admission_payment_items', ['admission_payment_id' => $paymentId, 'category' => 'Pendaftaran'], [
            'amount' => 250000,
        ]);

        $packageId = $this->upsert('question_packages', [
            'teacher_profile_id' => $teacherId,
            'subject_id' => $subjectId,
            'normalized_name' => 'paket-demo',
        ], ['name' => 'Paket Soal Demo']);
        $choiceQuestionId = $this->upsert('questions', ['content' => 'Berapakah hasil 7 x 8?'], [
            'subject_id' => $subjectId,
            'created_by' => $teacherId,
            'question_package_id' => $packageId,
            'question_type' => 'pilihan_ganda',
            'description' => 'Pilih satu jawaban yang benar.',
        ]);
        $essayQuestionId = $this->upsert('questions', ['content' => 'Jelaskan langkah menghitung luas persegi panjang.'], [
            'subject_id' => $subjectId,
            'created_by' => $teacherId,
            'question_package_id' => $packageId,
            'question_type' => 'esai',
            'grading_guide' => 'Jawaban menjelaskan perkalian panjang dan lebar.',
        ]);
        $optionIds = [];
        foreach ([
            ['content' => '54', 'is_correct' => false, 'sort_order' => 1],
            ['content' => '56', 'is_correct' => true, 'sort_order' => 2],
            ['content' => '64', 'is_correct' => false, 'sort_order' => 3],
            ['content' => '72', 'is_correct' => false, 'sort_order' => 4],
        ] as $option) {
            $optionIds[] = $this->upsert('answer_options', [
                'question_id' => $choiceQuestionId,
                'sort_order' => $option['sort_order'],
            ], $option);
        }

        $examStartsAt = $now->copy()->addDay()->setTime(9, 0);
        $examEndsAt = $examStartsAt->copy()->addHour();
        $examId = $this->upsert('exam_schedules', ['title' => 'Ujian Matematika Demo'], [
            'created_by' => $teacherId,
            'subject_id' => $subjectId,
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'question_package_id' => $packageId,
            'exam_type' => 'Sumatif',
            'delivery_type' => 'reguler',
            'description' => 'Jadwal contoh untuk pengujian ujian online.',
            'starts_at' => $examStartsAt,
            'ends_at' => $examEndsAt,
            'duration_minutes' => 60,
            'visibility_status' => 'active',
            'execution_status' => 'belum_dimulai',
            'show_scores' => true,
        ]);
        DB::table('exam_classes')->updateOrInsert(
            ['exam_schedule_id' => $examId, 'class_id' => $classId],
            ['created_at' => $now, 'updated_at' => $now],
        );
        $choiceItemId = $this->upsert('exam_question_items', [
            'exam_schedule_id' => $examId,
            'question_number' => 1,
        ], ['question_id' => $choiceQuestionId, 'score_weight' => 50]);
        $essayItemId = $this->upsert('exam_question_items', [
            'exam_schedule_id' => $examId,
            'question_number' => 2,
        ], ['question_id' => $essayQuestionId, 'score_weight' => 50]);
        $roomSessionId = $this->upsert('exam_room_sessions', [
            'exam_schedule_id' => $examId,
            'room_id' => $roomId,
        ], [
            'status' => 'tertutup',
            'opened_by' => $adminId,
        ]);
        DB::table('exam_room_students')->updateOrInsert(
            ['exam_schedule_id' => $examId, 'student_enrollment_id' => $enrollmentId],
            ['exam_room_session_id' => $roomSessionId, 'created_at' => $now, 'updated_at' => $now],
        );
        $this->upsert('exam_cards', ['student_profile_id' => $studentId], [
            'access_token_hash' => hash('sha256', 'DEMO-EXAM-TOKEN'),
            'access_token_encrypted' => Crypt::encryptString('DEMO-EXAM-TOKEN'),
        ]);
        $this->upsert('exam_proctors', [
            'exam_room_session_id' => $roomSessionId,
            'teacher_profile_id' => $teacherId,
        ], [
            'assigned_by' => $adminId,
            'status' => 'active',
            'starts_at' => $examStartsAt,
            'ends_at' => $examEndsAt,
        ]);
        $this->upsert('teacher_room_monitoring_permissions', [
            'teacher_profile_id' => $teacherId,
            'room_id' => $roomId,
        ], ['granted_by' => $adminId, 'is_active' => true]);
        $attemptId = $this->upsert('exam_attempts', [
            'exam_schedule_id' => $examId,
            'student_enrollment_id' => $enrollmentId,
        ], [
            'status' => 'submitted',
            'started_at' => $examStartsAt,
            'submitted_at' => $examStartsAt->copy()->addMinutes(45),
            'deadline_at' => $examEndsAt,
            'final_score' => 82,
            'focus_violation_count' => 1,
        ]);
        $choiceAttemptQuestionId = $this->upsert('exam_attempt_questions', [
            'exam_attempt_id' => $attemptId,
            'question_number' => 1,
        ], [
            'exam_question_item_id' => $choiceItemId,
            'source_question_id' => $choiceQuestionId,
            'question_type_snapshot' => 'pilihan_ganda',
            'content_snapshot' => 'Berapakah hasil 7 x 8?',
            'score_weight' => 50,
        ]);
        $essayAttemptQuestionId = $this->upsert('exam_attempt_questions', [
            'exam_attempt_id' => $attemptId,
            'question_number' => 2,
        ], [
            'exam_question_item_id' => $essayItemId,
            'source_question_id' => $essayQuestionId,
            'question_type_snapshot' => 'esai',
            'content_snapshot' => 'Jelaskan langkah menghitung luas persegi panjang.',
            'score_weight' => 50,
        ]);
        $snapshotOptionIds = [];
        foreach ($optionIds as $index => $optionId) {
            $sourceOption = DB::table('answer_options')->where('id', $optionId)->first();
            $snapshotOptionIds[] = $this->upsert('exam_attempt_options', [
                'exam_attempt_question_id' => $choiceAttemptQuestionId,
                'sort_order' => $index + 1,
            ], [
                'source_answer_option_id' => $optionId,
                'content_snapshot' => $sourceOption->content,
                'is_correct_snapshot' => $sourceOption->is_correct,
            ]);
        }
        $this->upsert('exam_answers', ['exam_attempt_question_id' => $choiceAttemptQuestionId], [
            'selected_option_id' => $snapshotOptionIds[1],
            'automatic_score' => 50,
        ]);
        $this->upsert('exam_answers', ['exam_attempt_question_id' => $essayAttemptQuestionId], [
            'text_answer' => 'Luas diperoleh dengan mengalikan panjang dan lebar.',
            'manual_score' => 32,
            'teacher_feedback' => 'Jawaban cukup jelas.',
            'graded_by' => $adminId,
            'graded_at' => $now,
        ]);
        $this->upsert('exam_marked_questions', ['exam_attempt_question_id' => $essayAttemptQuestionId], []);
        $this->upsert('exam_violations', [
            'exam_attempt_id' => $attemptId,
            'event_type' => 'tab_switch',
        ], [
            'details' => 'Perpindahan tab contoh.',
            'metadata' => json_encode(['count' => 1], JSON_THROW_ON_ERROR),
            'reported_by' => $adminId,
            'occurred_at' => $examStartsAt->copy()->addMinutes(10),
        ]);
        $this->upsert('exam_access_requests', ['exam_attempt_id' => $attemptId], [
            'reason' => 'Permintaan pemulihan akses contoh.',
            'status' => 'menunggu',
            'requested_at' => $examStartsAt->copy()->addMinutes(12),
        ]);
        $makeupStartsAt = $now->copy()->addDays(7)->setTime(9, 0);
        $makeupExamId = $this->upsert('exam_schedules', ['title' => 'Ujian Susulan Demo'], [
            'created_by' => $teacherId,
            'subject_id' => $subjectId,
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'question_package_id' => $packageId,
            'makeup_of_schedule_id' => $examId,
            'exam_type' => 'Susulan',
            'delivery_type' => 'susulan',
            'description' => 'Jadwal susulan contoh untuk pengujian.',
            'starts_at' => $makeupStartsAt,
            'ends_at' => $makeupStartsAt->copy()->addHour(),
            'duration_minutes' => 60,
            'visibility_status' => 'active',
            'execution_status' => 'belum_dimulai',
            'show_scores' => true,
        ]);
        $this->upsert('makeup_exam_candidates', [
            'makeup_exam_schedule_id' => $makeupExamId,
            'student_enrollment_id' => $enrollmentId,
        ], ['parent_exam_schedule_id' => $examId]);

        $this->upsert('student_attendance_records', [
            'student_profile_id' => $studentId,
            'recorded_on' => $today,
        ], [
            'student_enrollment_id' => $enrollmentId,
            'recorded_by_user_id' => $adminId,
            'check_in_at' => '07:15:00',
            'status' => 'present',
            'notes' => 'Presensi contoh.',
        ]);
        $leaveStart = $now->copy()->addDay()->toDateString();
        $this->upsert('student_leave_requests', [
            'student_profile_id' => $studentId,
            'starts_on' => $leaveStart,
            'ends_on' => $leaveStart,
            'reason' => 'Keperluan keluarga contoh.',
        ], [
            'student_enrollment_id' => $enrollmentId,
            'leave_type' => 'permission',
            'duration_days' => 1,
            'evidence_file_asset_id' => $sampleFileId,
            'status' => 'pending',
        ]);
        $violationTypeId = $this->upsert('violation_types', ['name' => 'Keterlambatan Demo'], [
            'category' => 'minor',
            'points' => 5,
            'sanction' => 'Pembinaan ringan.',
            'is_active' => true,
        ]);
        $this->upsert('student_violations', [
            'student_profile_id' => $studentId,
            'violation_type_id' => $violationTypeId,
            'occurred_on' => $today,
        ], [
            'student_enrollment_id' => $enrollmentId,
            'reported_by_user_id' => $adminId,
            'handled_by_user_id' => $counselorUserId,
            'description' => 'Catatan contoh untuk mencoba alur pembinaan.',
            'handling_status' => 'processing',
            'points_deducted' => 5,
            'points_after' => 95,
        ]);
        $activityId = $this->upsert('extracurricular_activities', ['name' => 'Klub Sains Demo'], [
            'advisor_teacher_profile_id' => $teacherId,
            'meeting_day' => 'Jumat',
            'meeting_start_at' => '15:00:00',
            'meeting_end_at' => '16:30:00',
            'location' => 'Laboratorium',
            'is_active' => true,
        ]);
        $this->upsert('extracurricular_memberships', [
            'student_profile_id' => $studentId,
            'extracurricular_activity_id' => $activityId,
            'joined_on' => $yearStart->toDateString(),
        ], ['student_enrollment_id' => $enrollmentId, 'role' => 'member']);
        $this->upsert('student_achievements', [
            'student_profile_id' => $studentId,
            'name' => 'Juara Lomba Sains Demo',
        ], [
            'student_enrollment_id' => $enrollmentId,
            'level' => 'school',
            'category' => 'Akademik',
            'points' => 10,
            'achieved_on' => $today,
            'certificate_file_asset_id' => $sampleFileId,
            'notes' => 'Prestasi contoh.',
        ]);
        $this->upsert('counseling_sessions', [
            'student_profile_id' => $studentId,
            'scheduled_at' => $now->copy()->addDays(2)->setTime(10, 0),
        ], [
            'student_enrollment_id' => $enrollmentId,
            'counselor_user_id' => $counselorUserId,
            'counselor_teacher_profile_id' => $counselorTeacherId,
            'service_type' => 'individual_counseling',
            'discussion_topic' => 'Topik konseling contoh dan tidak nyata.',
            'counseling_result' => 'Catatan uji rahasia.',
            'status' => 'scheduled',
            'is_confidential' => true,
        ]);
        $this->upsert('duty_reports', [
            'class_id' => $classId,
            'reported_on' => $today,
        ], [
            'student_profile_id' => $studentId,
            'recorded_by_user_id' => $adminId,
            'day_name' => [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu',
            ][$now->dayOfWeekIso],
            'status' => 'pending',
            'checklist' => json_encode(['Kebersihan kelas', 'Kerapian meja'], JSON_THROW_ON_ERROR),
            'evidence_file_asset_id' => $sampleFileId,
            'notes' => 'Laporan piket contoh.',
        ]);
        $assignmentId = $this->upsert('student_assignments', ['title' => 'Latihan Matematika Demo'], [
            'teacher_profile_id' => $teacherId,
            'subject_id' => $subjectId,
            'class_id' => $classId,
            'description' => 'Tugas contoh untuk menguji pengumpulan dan penilaian.',
            'deadline_at' => $now->copy()->addDays(3),
            'assignment_nature' => 'individual',
            'submission_type' => 'online',
            'attachment_file_asset_id' => $sampleFileId,
            'status' => 'active',
        ]);
        $this->upsert('student_assignment_submissions', [
            'student_assignment_id' => $assignmentId,
            'student_profile_id' => $studentId,
        ], [
            'answer_file_asset_id' => $sampleFileId,
            'student_notes' => 'Pengumpulan contoh.',
            'submitted_at' => $now,
            'status' => 'submitted',
        ]);
        $announcementId = $this->upsert('announcements', ['title' => 'Pengumuman Demo Sekolah'], [
            'published_by_user_id' => $adminId,
            'content' => 'Ini adalah pengumuman contoh untuk pengujian.',
            'published_at' => $now,
            'expires_at' => $now->copy()->addMonth(),
            'status' => 'published',
        ]);
        foreach ($roleIds as $roleName => $roleId) {
            DB::table('announcement_role_targets')->updateOrInsert(
                ['announcement_id' => $announcementId, 'role_id' => $roleId],
                ['created_at' => $now, 'updated_at' => $now],
            );
        }
        DB::table('announcement_reads')->updateOrInsert(
            ['announcement_id' => $announcementId, 'user_id' => $adminId],
            ['read_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        );

        $pklPeriodId = $this->upsert('pkl_periods', ['name' => 'Periode PKL Demo '.$schoolYear], [
            'academic_year_id' => $yearId,
            'starts_on' => $now->copy()->subMonth()->toDateString(),
            'ends_on' => $now->copy()->addMonths(2)->toDateString(),
            'status' => 'active',
        ]);
        $pklPlaceId = $this->upsert('pkl_places', ['name' => 'Mitra Teknologi Demo'], [
            'address' => 'Jl. Industri No. 5, Kota Contoh',
            'contact' => 'Siti Pembimbing',
            'email' => 'mitra@sintesadigital.test',
            'latitude' => -6.2000000,
            'longitude' => 106.8166660,
            'attendance_radius_meters' => 200,
            'work_days' => json_encode([1, 2, 3, 4, 5], JSON_THROW_ON_ERROR),
            'check_in_start' => '07:00:00',
            'check_in_end' => '09:00:00',
            'check_out_start' => '15:00:00',
            'check_out_end' => '18:00:00',
            'is_active' => true,
        ]);
        $holidayDate = $now->copy()->addDays(10)->toDateString();
        $this->upsert('pkl_place_holidays', [
            'pkl_place_id' => $pklPlaceId,
            'starts_on' => $holidayDate,
            'ends_on' => $holidayDate,
        ], ['name' => 'Hari Libur Demo']);
        $schoolMentorId = $this->upsert('pkl_mentors', ['teacher_profile_id' => $teacherId], [
            'person_id' => $teacherPersonId,
            'user_id' => $teacherUserId,
            'pkl_place_id' => $pklPlaceId,
            'mentor_type' => 'school',
            'employee_number' => 'DEMO-GRU-001',
            'position' => 'Pembimbing sekolah',
            'phone' => '081234567891',
            'is_active' => true,
        ]);
        $industryMentorId = $this->upsert('pkl_mentors', ['employee_number' => 'DEMO-MITRA-001'], [
            'person_id' => $industryMentorPersonId,
            'user_id' => $industryMentorUserId,
            'pkl_place_id' => $pklPlaceId,
            'mentor_type' => 'industry',
            'position' => 'Pembimbing industri',
            'phone' => '081234567892',
            'is_active' => true,
        ]);
        $placementId = $this->upsert('pkl_placements', [
            'pkl_period_id' => $pklPeriodId,
            'student_profile_id' => $studentId,
        ], [
            'pkl_place_id' => $pklPlaceId,
            'student_enrollment_id' => $enrollmentId,
            'school_mentor_id' => $schoolMentorId,
            'industry_mentor_id' => $industryMentorId,
            'starts_on' => $now->copy()->subMonth()->toDateString(),
            'ends_on' => $now->copy()->addMonths(2)->toDateString(),
            'status' => 'active',
        ]);
        $this->upsert('pkl_attendance_records', [
            'pkl_placement_id' => $placementId,
            'attendance_date' => $today,
        ], [
            'status' => 'present',
            'time_in' => '07:55:00',
            'time_out' => '16:00:00',
            'check_in_latitude' => -6.2000000,
            'check_in_longitude' => 106.8166660,
            'notes' => 'Presensi PKL contoh.',
            'photo_file_asset_id' => $sampleFileId,
        ]);
        $journalId = $this->upsert('pkl_journal_entries', [
            'pkl_placement_id' => $placementId,
            'activity_date' => $today,
            'title' => 'Mempelajari alur kerja demo',
        ], [
            'activity' => 'Mencatat kegiatan harian untuk contoh pengujian.',
            'documentation_file_asset_id' => $sampleFileId,
            'status' => 'submitted',
            'mentor_note' => 'Catatan pembimbing contoh.',
            'reviewed_by_mentor_id' => $industryMentorId,
            'reviewed_at' => $now,
        ]);
        $this->upsert('pkl_journal_reviews', [
            'pkl_journal_entry_id' => $journalId,
            'pkl_mentor_id' => $industryMentorId,
        ], [
            'reviewed_by_user_id' => $adminId,
            'status' => 'approved',
            'notes' => 'Jurnal contoh telah diperiksa.',
            'reviewed_at' => $now,
        ]);
        $this->upsert('pkl_grades', [
            'pkl_placement_id' => $placementId,
            'pkl_mentor_id' => $industryMentorId,
        ], [
            'score' => 88,
            'feedback' => 'Kinerja baik pada data uji.',
            'status' => 'published',
            'graded_on' => $today,
            'published_at' => $now,
        ]);

        $scheduleId = $this->upsert('academic_schedules', [
            'academic_year_id' => $yearId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_profile_id' => $teacherId,
            'day_of_week' => $now->dayOfWeekIso,
            'lesson_period' => 1,
        ], [
            'semester_id' => $semesterId,
            'teaching_assignment_id' => $teachingAssignmentId,
            'time_label' => '08.00–08.45',
            'starts_at' => '08:00:00',
            'ends_at' => '08:45:00',
            'room_id' => $roomId,
            'status' => 'active',
        ]);
        $this->upsert('academic_teacher_attendance_records', [
            'teacher_profile_id' => $teacherId,
            'recorded_on' => $today,
        ], [
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'status' => 'present',
            'notes' => 'Presensi guru contoh.',
        ]);
        $this->upsert('academic_student_attendance_records', [
            'student_profile_id' => $studentId,
            'academic_schedule_id' => $scheduleId,
            'recorded_on' => $today,
        ], [
            'student_enrollment_id' => $enrollmentId,
            'subject_id' => $subjectId,
            'teacher_profile_id' => $teacherId,
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'status' => 'present',
        ]);
        $this->upsert('academic_teaching_journals', [
            'academic_schedule_id' => $scheduleId,
            'journal_date' => $today,
        ], [
            'teacher_profile_id' => $teacherId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'lesson_period' => 1,
            'meeting_number' => 1,
            'competency_summary' => 'Menerapkan konsep operasi bilangan.',
            'notes' => 'Jurnal pembelajaran contoh.',
        ]);
        $this->upsert('academic_duty_rosters', [
            'teacher_profile_id' => $teacherId,
            'day_of_week' => $now->dayOfWeekIso,
            'time_label' => 'Pagi',
        ], [
            'academic_year_id' => $yearId,
            'semester_id' => $semesterId,
            'starts_at' => '07:00:00',
            'ends_at' => '08:00:00',
            'status' => 'active',
        ]);
        $this->upsert('academic_duty_replacements', [
            'teacher_profile_id' => $teacherId,
            'replacement_date' => $now->copy()->addDay()->toDateString(),
            'shift' => 'Pagi',
        ], [
            'original_teacher_profile_id' => $teacherId,
            'notes' => 'Pengganti piket contoh.',
        ]);

        $this->upsert('school_calendar_events', [
            'title' => 'Kegiatan Sekolah Demo',
            'starts_at' => $now->copy()->addDays(5)->setTime(8, 0),
        ], [
            'description' => 'Agenda contoh untuk kalender sekolah.',
            'event_type' => 'school_activity',
            'ends_at' => $now->copy()->addDays(5)->setTime(12, 0),
            'is_all_day' => false,
            'status' => 'scheduled',
        ]);
        $this->upsert('notifications', [
            'user_id' => $adminId,
            'type' => 'demo',
            'title' => 'Data uji siap digunakan',
        ], [
            'body' => 'Data contoh SintesaDigital berhasil disiapkan.',
            'action_url' => '/modules',
            'read_at' => null,
        ]);
        DB::table('activity_logs')->updateOrInsert(
            [
                'actor_user_id' => $adminId,
                'module_key' => 'core',
                'action' => 'demo.seeded',
            ],
            [
                'after_data' => json_encode(['message' => 'Contoh aktivitas untuk pengujian.'], JSON_THROW_ON_ERROR),
                'occurred_at' => $now,
            ],
        );
    }

    private function person(string $email, array $attributes): int
    {
        return $this->upsert('people', ['email' => $email], $attributes + [
            'date_of_birth' => '2000-01-01',
            'place_of_birth' => 'Kota Contoh',
            'religion' => 'Islam',
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1, Kota Contoh',
        ]);
    }

    private function upsert(string $table, array $identity, array $values): int
    {
        $now = now();
        $values += ['created_at' => $now, 'updated_at' => $now];
        DB::table($table)->updateOrInsert($identity, $values);

        return (int) DB::table($table)->where($identity)->value('id');
    }

    private function sampleDocument(int $uploadedBy): int
    {
        $path = 'demo/berkas-contoh-pendaftaran.pdf';
        $content = $this->pdfDocument();
        if (! Storage::disk('public')->put($path, $content)) {
            throw new RuntimeException("Unable to write the demo attachment to [{$path}].");
        }

        $this->upsert('file_assets', ['storage_path' => $path], [
            'original_name' => 'Berkas Contoh Pendaftaran.pdf',
            'disk' => 'public',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($content),
            'checksum' => hash('sha256', $content),
            'uploaded_by' => $uploadedBy,
        ]);

        return (int) DB::table('file_assets')->where('storage_path', $path)->value('id');
    }

    private function pdfDocument(): string
    {
        $stream = 'BT /F1 16 Tf 50 780 Td (Berkas contoh SintesaDigital) Tj 0 -30 Td (Hanya untuk pengujian lokal.) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
        ];
        $document = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($document);
            $document .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($document);
        $document .= "xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $document .= sprintf("%010d 00000 n \n", $offset);
        }
        $document .= "trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF\n";

        return $document;
    }
}
