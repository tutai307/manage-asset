<?php

namespace Database\Seeders;

use App\Actions\Surveys\SaveSurvey;
use App\Models\Survey;
use Illuminate\Database\Seeder;

/**
 * The research plan's questionnaires (appendices 1 and 2) as draft surveys, so the administrator
 * only has to read them through and open them (AM-064). Questions only: no answer is ever seeded.
 * A survey whose title already exists is left exactly as it is.
 */
class ResearchSurveySeeder extends Seeder
{
    private const STUDENT_INTRO = 'Không có câu trả lời đúng hay sai; em hãy chọn theo đúng suy nghĩ của mình. '
        .'Câu trả lời không ảnh hưởng đến điểm số.';

    public function run(SaveSurvey $saveSurvey): void
    {
        foreach ($this->surveys() as $survey) {
            if (Survey::query()->where('title', $survey['title'])->exists()) {
                continue;
            }

            $saveSurvey->handle(null, null, $survey);
        }
    }

    /**
     * @return list<array{title: string, description: string, audience: string, questions: list<array<string, mixed>>}>
     */
    private function surveys(): array
    {
        $partOne = [
            $this->scale('Em tự tin khi nói một câu tiếng Anh đơn giản với người khác.'),
            $this->scale('Em trả lời được khi được hỏi bằng tiếng Anh về bản thân, gia đình, trường lớp.'),
            $this->scale('Em có thể nói qua lại một đoạn hội thoại ngắn (3–4 lượt) bằng tiếng Anh.'),
            $this->scale('Em sợ nói sai khi nói tiếng Anh.'),
            $this->scale('Ở nhà em có người hoặc công cụ để luyện nói tiếng Anh.'),
            $this->scale('Em chủ động tự học tiếng Anh ở nhà, ngoài việc làm bài tập được giao.'),
            [
                'type' => 'single_choice',
                'prompt' => 'Trung bình mỗi tuần, em tự luyện nói tiếng Anh ở nhà bao nhiêu buổi?',
                'options' => ['Không buổi nào', '1 buổi', '2–3 buổi', 'Từ 4 buổi trở lên'],
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Khi luyện nói, điều gì khó nhất với em? (có thể chọn nhiều ý)',
                'options' => ['Không biết nói câu thế nào', 'Không có người nói cùng', 'Không biết mình nói đúng hay sai', 'Ngại, sợ sai'],
                'allows_other' => true,
            ],
        ];

        $partTwo = [
            $this->scale('Phần mềm dễ sử dụng.'),
            $this->scale('Phần tiếng Việt trong phần mềm giúp em hiểu bài và dám nói hơn.'),
            $this->scale('Nhận xét của phần mềm giúp em biết cách nói đúng hơn.'),
            $this->scale('Em thích luyện nói với bạn đồng hành (Miu, Robo, Dino, Oli).'),
            $this->scale('Nội dung luyện tập giống với bài em đang học trên lớp.'),
            $this->scale('Em muốn tiếp tục dùng phần mềm để tự học.'),
            ['type' => 'single_choice', 'prompt' => 'Em thường dùng phần mềm ở đâu?', 'options' => ['Ở trường', 'Ở nhà', 'Cả hai']],
            ['type' => 'single_choice', 'prompt' => 'Có lần nào phần mềm nói điều không phù hợp, sai, hoặc làm em khó chịu không?', 'options' => ['Không', 'Có']],
            $this->text('Nếu em chọn "Có" ở câu trên, đó là điều gì?'),
            $this->text('Em thích nhất điều gì ở phần mềm?'),
            $this->text('Theo em, phần mềm cần sửa hoặc thêm gì?'),
        ];

        return [
            [
                'title' => 'Phiếu khảo sát học sinh – Trước thử nghiệm',
                'description' => self::STUDENT_INTRO,
                'audience' => 'students',
                'questions' => $partOne,
            ],
            [
                'title' => 'Phiếu khảo sát học sinh – Sau thử nghiệm',
                'description' => self::STUDENT_INTRO,
                'audience' => 'students',
                'questions' => [...$partOne, ...$partTwo],
            ],
            [
                'title' => 'Phiếu khảo sát giáo viên – Sau thử nghiệm',
                'description' => 'Dành cho giáo viên dạy lớp thử nghiệm, làm sau thời gian thử nghiệm.',
                'audience' => 'teachers',
                'questions' => [
                    ['type' => 'text', 'prompt' => 'Số tuần thầy/cô đã sử dụng phần mềm', 'required' => true],
                    $this->scale('Nội dung trong phần mềm bám sát chương trình Global Success của lớp.'),
                    $this->scale('Nội dung phù hợp với trình độ học sinh và không có nội dung không phù hợp lứa tuổi.'),
                    $this->scale('Nhận xét của AI về câu nói, bài viết của học sinh nhìn chung là chính xác.'),
                    $this->scale('Phần mềm giúp tôi tiết kiệm thời gian soạn bài, giao bài.'),
                    $this->scale('Trang theo dõi tiến độ giúp tôi biết học sinh nào cần hỗ trợ.'),
                    $this->scale('Học sinh tích cực luyện nói hơn so với trước khi dùng phần mềm.'),
                    $this->scale('Tôi muốn tiếp tục dùng phần mềm sau thời gian thử nghiệm.'),
                    $this->text('Ưu điểm nổi bật của phần mềm'),
                    $this->text('Hạn chế hoặc lỗi đã gặp'),
                    $this->text('Đề xuất cải tiến'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function scale(string $prompt): array
    {
        return ['type' => 'scale', 'prompt' => $prompt];
    }

    /**
     * @return array<string, mixed>
     */
    private function text(string $prompt): array
    {
        return ['type' => 'text', 'prompt' => $prompt, 'required' => false];
    }
}
