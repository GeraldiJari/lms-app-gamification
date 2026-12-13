<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $now = now();

            /*
            |--------------------------------------------------------------------------
            | Helper: insert or update berdasarkan identitas unik
            |--------------------------------------------------------------------------
            */
            $save = function (string $table, array $identity, array $values) use ($now) {
                $query = DB::table($table);

                foreach ($identity as $column => $value) {
                    $query->where($column, $value);
                }

                $existing = $query->first();

                $values['updated_at'] = $now;

                if ($existing) {
                    DB::table($table)
                        ->where('id', $existing->id)
                        ->update($values);

                    return $existing->id;
                }

                $values['created_at'] = $now;

                return DB::table($table)->insertGetId(
                    array_merge($identity, $values)
                );
            };

            /*
            |--------------------------------------------------------------------------
            | 1. USERS
            |--------------------------------------------------------------------------
            */
            $password = Hash::make('password123');

            $users = [];

            $userData = [
                [
                    'key' => 'admin',
                    'name' => 'Administrator LMS',
                    'nis' => null,
                    'email' => 'admin@lms.test',
                    'role' => 'admin',
                ],
                [
                    'key' => 'teacher1',
                    'name' => 'Budi Santoso',
                    'nis' => null,
                    'email' => 'budi@lms.test',
                    'role' => 'teacher',
                ],
                [
                    'key' => 'teacher2',
                    'name' => 'Siti Rahmawati',
                    'nis' => null,
                    'email' => 'siti@lms.test',
                    'role' => 'teacher',
                ],
                [
                    'key' => 'student1',
                    'name' => 'Andi Pratama',
                    'nis' => '2026001',
                    'email' => 'andi@lms.test',
                    'role' => 'student',
                ],
                [
                    'key' => 'student2',
                    'name' => 'Dewi Lestari',
                    'nis' => '2026002',
                    'email' => 'dewi@lms.test',
                    'role' => 'student',
                ],
                [
                    'key' => 'student3',
                    'name' => 'Rizky Ramadhan',
                    'nis' => '2026003',
                    'email' => 'rizky@lms.test',
                    'role' => 'student',
                ],
                [
                    'key' => 'student4',
                    'name' => 'Putri Amelia',
                    'nis' => '2026004',
                    'email' => 'putri@lms.test',
                    'role' => 'student',
                ],
                [
                    'key' => 'student5',
                    'name' => 'Fajar Maulana',
                    'nis' => '2026005',
                    'email' => 'fajar@lms.test',
                    'role' => 'student',
                ],
            ];

            foreach ($userData as $data) {
                $users[$data['key']] = $save(
                    'users',
                    ['email' => $data['email']],
                    [
                        'name' => $data['name'],
                        'nis' => $data['nis'],
                        'password' => $password,
                        'role' => $data['role'],
                        'email_verified_at' => $now,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 2. COURSES DAN ENROLLMENT
            |--------------------------------------------------------------------------
            */
            $courses = [];

            $courses['web'] = $save(
                'courses',
                ['name' => 'Pemrograman Web'],
                [
                    'description' => 'Pembelajaran dasar hingga lanjutan pemrograman web.',
                    'teacher_id' => $users['teacher1'],
                    'join_code' => 'WEB2026A',
                ]
            );

            $courses['database'] = $save(
                'courses',
                ['name' => 'Basis Data'],
                [
                    'description' => 'Pembelajaran konsep basis data dan SQL.',
                    'teacher_id' => $users['teacher2'],
                    'join_code' => 'DB2026A',
                ]
            );

            $enrollments = [
                'web' => ['student1', 'student2', 'student3'],
                'database' => ['student3', 'student4', 'student5'],
            ];

            foreach ($enrollments as $courseKey => $studentKeys) {
                foreach ($studentKeys as $studentKey) {
                    DB::table('course_user')->insertOrIgnore([
                        'course_id' => $courses[$courseKey],
                        'user_id' => $users[$studentKey],
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 3. SESSIONS DAN MATERIALS
            |--------------------------------------------------------------------------
            */
            $sessions = [];
            $materials = [];

            $courseContent = [
                'web' => [
                    [
                        'title' => 'Pengenalan Pemrograman Web',
                        'week' => 1,
                        'description' => 'Pengenalan HTML, CSS, dan konsep web.',
                        'material_title' => 'Dasar-Dasar HTML dan CSS',
                        'material_content' => [
                            'type' => 'doc',
                            'content' => '<h2>Pengenalan HTML</h2><p>HTML digunakan untuk menyusun struktur halaman web. CSS digunakan untuk mengatur tampilan halaman.</p>',
                        ],
                    ],
                    [
                        'title' => 'PHP dan Laravel',
                        'week' => 2,
                        'description' => 'Pengenalan PHP dan framework Laravel.',
                        'material_title' => 'Dasar PHP dan Laravel',
                        'material_content' => [
                            'type' => 'doc',
                            'content' => '<h2>Pengenalan PHP</h2><p>PHP merupakan bahasa pemrograman server-side. Laravel merupakan framework PHP untuk membangun aplikasi web.</p>',
                        ],
                    ],
                ],
                'database' => [
                    [
                        'title' => 'Konsep Dasar Basis Data',
                        'week' => 1,
                        'description' => 'Pengenalan basis data, tabel, dan relasi.',
                        'material_title' => 'Pengantar Basis Data',
                        'material_content' => [
                            'type' => 'doc',
                            'content' => '<h2>Basis Data</h2><p>Basis data merupakan kumpulan data yang disimpan dan dikelola secara terstruktur.</p>',
                        ],
                    ],
                    [
                        'title' => 'SQL dan Relasi Tabel',
                        'week' => 2,
                        'description' => 'Mempelajari query SQL dan relasi antar tabel.',
                        'material_title' => 'Dasar SQL',
                        'material_content' => [
                            'type' => 'doc',
                            'content' => '<h2>SQL</h2><p>SQL digunakan untuk mengelola dan mengambil data dari basis data relasional.</p>',
                        ],
                    ],
                ],
            ];

            foreach ($courseContent as $courseKey => $weeks) {
                foreach ($weeks as $week) {
                    $sessionId = $save(
                        'sessions',
                        [
                            'course_id' => $courses[$courseKey],
                            'week_number' => $week['week'],
                        ],
                        [
                            'title' => $week['title'],
                            'description' => $week['description'],
                        ]
                    );

                    $sessions[$courseKey][$week['week']] = $sessionId;

                    $materials[$courseKey][$week['week']] = $save(
                        'materials',
                        ['session_id' => $sessionId],
                        [
                            'title' => $week['material_title'],
                            'content' => json_encode(
                                $week['material_content'],
                                JSON_UNESCAPED_UNICODE
                            ),
                            'file_path' => null,
                        ]
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 4. ASSIGNMENTS DAN SUBMISSIONS
            |--------------------------------------------------------------------------
            */
            $assignments = [];

            $assignmentData = [
                'web' => [
                    'title' => 'Membuat Halaman Profil HTML',
                    'description' => 'Buat halaman profil sederhana menggunakan HTML dan CSS.',
                ],
                'database' => [
                    'title' => 'Membuat Database Sederhana',
                    'description' => 'Buat database dan tabel menggunakan perintah SQL.',
                ],
            ];

            foreach ($assignmentData as $courseKey => $data) {
                $assignmentId = $save(
                    'assignments',
                    [
                        'session_id' => $sessions[$courseKey][1],
                        'title' => $data['title'],
                    ],
                    [
                        'description' => $data['description'],
                        'deadline' => $now->copy()->addDays(14),
                    ]
                );

                $assignments[$courseKey] = $assignmentId;

                foreach ($enrollments[$courseKey] as $studentKey) {
                    $save(
                        'submissions',
                        [
                            'assignment_id' => $assignmentId,
                            'user_id' => $users[$studentKey],
                        ],
                        [
                            'file_path' => null,
                            'original_filename' => null,
                            'score' => 85,
                            'feedback' => 'Contoh penilaian submission.',
                            'submitted_at' => $now,
                        ]
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 5. QUIZZES, QUESTIONS, OPTIONS, ATTEMPTS, ANSWERS
            |--------------------------------------------------------------------------
            */
            $quizData = [
                'web' => [
                    'title' => 'Kuis Dasar Pemrograman Web',
                    'description' => 'Kuis pengenalan HTML dan CSS.',
                    'questions' => [
                        [
                            'text' => 'Apa kepanjangan dari HTML?',
                            'options' => [
                                ['text' => 'HyperText Markup Language', 'correct' => true],
                                ['text' => 'HighText Machine Language', 'correct' => false],
                                ['text' => 'HyperTool Multi Language', 'correct' => false],
                                ['text' => 'HomeText Markup Language', 'correct' => false],
                            ],
                            'answer' => 0,
                        ],
                        [
                            'text' => 'Apa fungsi utama CSS?',
                            'options' => [
                                ['text' => 'Mengatur tampilan halaman web', 'correct' => true],
                                ['text' => 'Mengelola database', 'correct' => false],
                                ['text' => 'Menjalankan server', 'correct' => false],
                                ['text' => 'Mengirim email', 'correct' => false],
                            ],
                            'answer' => 0,
                        ],
                    ],
                ],
                'database' => [
                    'title' => 'Kuis Dasar Basis Data',
                    'description' => 'Kuis pengenalan database dan SQL.',
                    'questions' => [
                        [
                            'text' => 'Apa fungsi utama DBMS?',
                            'options' => [
                                ['text' => 'Mengelola basis data', 'correct' => true],
                                ['text' => 'Mengedit gambar', 'correct' => false],
                                ['text' => 'Membuat animasi', 'correct' => false],
                                ['text' => 'Mengatur jaringan listrik', 'correct' => false],
                            ],
                            'answer' => 0,
                        ],
                        [
                            'text' => 'Perintah SQL untuk mengambil data adalah?',
                            'options' => [
                                ['text' => 'SELECT', 'correct' => true],
                                ['text' => 'DELETE', 'correct' => false],
                                ['text' => 'DROP', 'correct' => false],
                                ['text' => 'INSERT', 'correct' => false],
                            ],
                            'answer' => 0,
                        ],
                    ],
                ],
            ];

            $quizAttempts = [];

            foreach ($quizData as $courseKey => $data) {
                $quizId = $save(
                    'quizzes',
                    ['title' => $data['title']],
                    [
                        'session_id' => $sessions[$courseKey][2],
                        'description' => $data['description'],
                        'type' => 'practice',
                        'time_limit' => 15,
                        'deadline' => $now->copy()->addDays(14),
                        'auto_scoring' => true,
                        'max_attempts' => 3,
                    ]
                );

                $questionIds = [];
                $correctOptionIds = [];

                foreach ($data['questions'] as $index => $questionData) {
                    $questionId = $save(
                        'questions',
                        [
                            'quiz_id' => $quizId,
                            'question_text' => $questionData['text'],
                        ],
                        [
                            'type' => 'single_choice',
                            'points' => 10,
                        ]
                    );

                    $questionIds[] = $questionId;

                    $optionIds = [];

                    foreach ($questionData['options'] as $optionData) {
                        $optionIds[] = $save(
                            'question_options',
                            [
                                'question_id' => $questionId,
                                'option_text' => $optionData['text'],
                            ],
                            [
                                'is_correct' => $optionData['correct'],
                            ]
                        );
                    }

                    $correctOptionIds[] = $optionIds[$questionData['answer']];
                }

                foreach ($enrollments[$courseKey] as $studentKey) {
                    $attemptId = $save(
                        'quiz_attempts',
                        [
                            'quiz_id' => $quizId,
                            'user_id' => $users[$studentKey],
                        ],
                        [
                            'score' => 100,
                            'started_at' => $now,
                            'finished_at' => $now,
                        ]
                    );

                    $quizAttempts[$courseKey][$studentKey] = $attemptId;

                    foreach ($questionIds as $index => $questionId) {
                        $answerId = $save(
                            'quiz_answers',
                            [
                                'attempt_id' => $attemptId,
                                'question_id' => $questionId,
                            ],
                            [
                                'selected_option_id' => $correctOptionIds[$index],
                                'answer_text' => null,
                                'essay_score' => null,
                                'essay_feedback' => null,
                            ]
                        );
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 6. MATERIAL PROGRESS
            |--------------------------------------------------------------------------
            */
            foreach ($enrollments as $courseKey => $studentKeys) {
                foreach ($studentKeys as $studentKey) {
                    foreach ($materials[$courseKey] as $materialId) {
                        DB::table('material_progress')->updateOrInsert(
                            [
                                'user_id' => $users[$studentKey],
                                'material_id' => $materialId,
                            ],
                            [
                                'completed_at' => $now,
                                'updated_at' => $now,
                                'created_at' => $now,
                            ]
                        );
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 7. POINT RULES
            |--------------------------------------------------------------------------
            */
            $rules = [
                [
                    'key' => 'material_completed',
                    'name' => 'Menyelesaikan Materi',
                    'description' => 'Poin ketika mahasiswa menyelesaikan materi.',
                    'points' => 5,
                ],
                [
                    'key' => 'assignment_submitted',
                    'name' => 'Mengumpulkan Tugas',
                    'description' => 'Poin ketika mahasiswa mengumpulkan tugas.',
                    'points' => 10,
                ],
                [
                    'key' => 'quiz_completed',
                    'name' => 'Menyelesaikan Kuis',
                    'description' => 'Poin ketika mahasiswa menyelesaikan kuis.',
                    'points' => 15,
                ],
            ];

            foreach ($rules as $rule) {
                $save(
                    'point_rules',
                    ['key' => $rule['key']],
                    [
                        'name' => $rule['name'],
                        'description' => $rule['description'],
                        'points' => $rule['points'],
                        'is_active' => true,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 8. BADGES
            |--------------------------------------------------------------------------
            */
            $badgeData = [
                [
                    'name' => 'Pemula',
                    'description' => 'Memulai perjalanan pembelajaran.',
                    'icon' => 'star',
                    'rarity' => 'common',
                    'required_points' => 10,
                ],
                [
                    'name' => 'Rajin Belajar',
                    'description' => 'Mengumpulkan poin pembelajaran.',
                    'icon' => 'book-open',
                    'rarity' => 'rare',
                    'required_points' => 30,
                ],
                [
                    'name' => 'Berprestasi',
                    'description' => 'Menunjukkan konsistensi dalam belajar.',
                    'icon' => 'trophy',
                    'rarity' => 'epic',
                    'required_points' => 50,
                ],
            ];

            $badges = [];

            foreach ($badgeData as $badge) {
                $badges[] = $save(
                    'badges',
                    ['name' => $badge['name']],
                    [
                        'description' => $badge['description'],
                        'icon' => $badge['icon'],
                        'image_path' => null,
                        'rarity' => $badge['rarity'],
                        'required_points' => $badge['required_points'],
                        'is_active' => true,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 9. POINT LOGS
            |--------------------------------------------------------------------------
            */
            foreach ($enrollments as $courseKey => $studentKeys) {
                foreach ($studentKeys as $studentKey) {
                    $userId = $users[$studentKey];

                    foreach ($materials[$courseKey] as $materialId) {
                        $save(
                            'point_logs',
                            [
                                'user_id' => $userId,
                                'source_type' => 'App\\Models\\Material',
                                'source_id' => $materialId,
                                'rule_key' => 'material_completed',
                            ],
                            [
                                'points' => 5,
                                'description' => 'Menyelesaikan materi pembelajaran.',
                            ]
                        );
                    }

                    $save(
                        'point_logs',
                        [
                            'user_id' => $userId,
                            'source_type' => 'App\\Models\\Assignment',
                            'source_id' => $assignments[$courseKey],
                            'rule_key' => 'assignment_submitted',
                        ],
                        [
                            'points' => 10,
                            'description' => 'Mengumpulkan tugas pembelajaran.',
                        ]
                    );

                    $save(
                        'point_logs',
                        [
                            'user_id' => $userId,
                            'source_type' => 'App\\Models\\QuizAttempt',
                            'source_id' => $quizAttempts[$courseKey][$studentKey],
                            'rule_key' => 'quiz_completed',
                        ],
                        [
                            'points' => 15,
                            'description' => 'Menyelesaikan kuis.',
                        ]
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 10. TOTAL POINTS DAN USER BADGES
            |--------------------------------------------------------------------------
            */
            foreach ($users as $userKey => $userId) {
                if (!str_starts_with($userKey, 'student')) {
                    continue;
                }

                $totalPoints = DB::table('point_logs')
                    ->where('user_id', $userId)
                    ->sum('points');

                $save(
                    'points',
                    ['user_id' => $userId],
                    ['total_points' => $totalPoints]
                );

                foreach ($badges as $badgeId) {
                    $badge = DB::table('badges')->find($badgeId);

                    if ($badge && $totalPoints >= $badge->required_points) {
                        DB::table('user_badges')->updateOrInsert(
                            [
                                'user_id' => $userId,
                                'badge_id' => $badgeId,
                            ],
                            ['earned_at' => $now]
                        );
                    }
                }
            }
        });
    }
}
