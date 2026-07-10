<?php

namespace Database\Seeders;

use App\Enums\FaqStatus;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $adminUserId = User::query()->orderBy('id')->value('id');

        foreach ($this->items() as $index => $item) {
            Faq::query()->updateOrCreate(
                ['question' => $item['question']],
                [
                    'answer' => $item['answer'],
                    'category' => $item['category'],
                    'sort_order' => ($index + 1) * 10,
                    'status' => FaqStatus::Active->value,
                    'created_by' => $adminUserId,
                    'updated_by' => $adminUserId,
                ],
            );
        }
    }

    /**
     * @return list<array{question:string,answer:string,category:string}>
     */
    private function items(): array
    {
        return [
            [
                'question' => 'Program ini untuk siapa?',
                'answer' => 'Saat ini untuk umum remaja dan dewasa, laki-laki dan perempuan.',
                'category' => 'Pendaftaran',
            ],
            [
                'question' => "Apakah benar-benar bisa ikut dari nol, belum bisa membaca Al-Qur'an sama sekali?",
                'answer' => 'Bisa.',
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Apakah ada batasan usia?',
                'answer' => 'Mulai dari tingkat remaja/SMP sampai lansia.',
                'category' => 'Pendaftaran',
            ],
            [
                'question' => 'Apakah kelas dipisah antara ikhwan dan akhwat?',
                'answer' => 'Ya.',
                'category' => 'Halaqoh',
            ],
            [
                'question' => 'Jadwalnya hari apa dan jam berapa?',
                'answer' => "Setiap ba'da Maghrib.\n\nIkhwan\nAhad\nSenin\nSelasa\nJumat\n\nAkhwat\nSenin\nSelasa\nRabu\nJumat",
                'category' => 'Jadwal',
            ],
            [
                'question' => 'Berapa lama durasi setiap pertemuan?',
                'answer' => 'Sekitar 10-15 menit per peserta (Talaqqi).',
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Berapa lama sampai lulus?',
                'answer' => "Sampai khatam Al-Qur'an dan memiliki bacaan yang baik dan benar.",
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Apakah ada biaya?',
                'answer' => "Tidak ada.\n\nProgram ini gratis.",
                'category' => 'Pendaftaran',
            ],
            [
                'question' => 'Metode belajar apa yang digunakan?',
                'answer' => "Metode Talaqqi dan Musyafahah.\n\nPeserta yang belum bisa membaca menggunakan Iqra Remaja-Dewasa hingga selesai.\n\nSetelah itu dilanjutkan Tahsin mulai Juz 30.",
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Apakah harus membawa mushaf atau buku Iqra sendiri?',
                'answer' => 'Tidak harus.',
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Kalau bacaan saya masih terbata-bata apakah boleh ikut?',
                'answer' => 'Boleh.',
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Bagaimana jika tidak bisa hadir?',
                'answer' => "Tidak mengapa.\n\nSilakan hadir kembali pada pertemuan berikutnya.",
                'category' => 'Kehadiran',
            ],
            [
                'question' => 'Apakah ada ujian atau evaluasi?',
                'answer' => 'Saat ini belum ada ujian khusus.',
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Berapa jumlah peserta dalam satu halaqoh?',
                'answer' => 'Maksimal 4-5 peserta.',
                'category' => 'Halaqoh',
            ],
            [
                'question' => 'Siapa pembimbingnya?',
                'answer' => 'Sebagian besar pembimbing telah menyelesaikan hafalan 30 juz dan memiliki sanad.',
                'category' => 'Halaqoh',
            ],
            [
                'question' => 'Apakah peserta dikelompokkan berdasarkan kemampuan?',
                'answer' => 'Saat ini belum.',
                'category' => 'Pembelajaran',
            ],
            [
                'question' => 'Setelah lulus Tahsin apakah ada program Tahfidz?',
                'answer' => 'Ya. Peserta dapat melanjutkan ke Tahfidz setelah memiliki bacaan yang baik.',
                'category' => 'Tahfidz',
            ],
            [
                'question' => 'Bagaimana cara mendaftar?',
                'answer' => 'Hubungi Admin Sahabat Ummuh melalui WhatsApp atau datang langsung ke Masjid Ummuh.',
                'category' => 'Pendaftaran',
            ],
            [
                'question' => 'Apakah masih bisa bergabung jika program sudah berjalan?',
                'answer' => 'Bisa.',
                'category' => 'Pendaftaran',
            ],
            [
                'question' => 'Apakah mendapat sertifikat?',
                'answer' => 'Saat ini belum.',
                'category' => 'Lainnya',
            ],
        ];
    }
}
