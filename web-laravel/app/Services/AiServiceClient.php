<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AiServiceClient
{
    public function analyzeCv(Application $application): array
    {
        $fileExists = Storage::disk('public')->exists($application->cv_file_path);

        if ($fileExists == FALSE) {
            return [
                'ok' => false,
                'error' => 'Không tìm thấy file CV trên máy chủ.',
            ];
        }

        $fullPath = Storage::disk('public')->path($application->cv_file_path);
        $fileContent = file_get_contents($fullPath);

        if ($fileContent === FALSE) {
            return [
                'ok' => false,
                'error' => 'Không thể đọc file CV từ ổ đĩa.',
            ];
        }

        $baseUrl = rtrim((string) env('AI_SERVICE_URL', 'http://127.0.0.1:8001'), '/');
        $endpoint = $baseUrl . '/api/analyze-cv';

        $job = $application->job;
        $formFields = [
            'jd_title' => '',
            'jd_description' => '',
            'jd_required_skills' => '[]',
            'jd_min_years' => '0',
            'weight_skills' => '0.45',
            'weight_semantic' => '0.35',
            'weight_experience' => '0.20',
        ];

        if ($job != null) {
            $requiredSkills = $job->required_skills;
            if (is_array($requiredSkills) == FALSE) {
                $requiredSkills = [];
            }

            $formFields['jd_title'] = (string) $job->title;
            $formFields['jd_description'] = (string) $job->description;
            $formFields['jd_required_skills'] = json_encode($requiredSkills, JSON_UNESCAPED_UNICODE);
            $formFields['jd_min_years'] = (string) $job->min_years;
            $formFields['weight_skills'] = (string) $job->weight_skills;
            $formFields['weight_semantic'] = (string) $job->weight_semantic;
            $formFields['weight_experience'] = (string) $job->weight_experience;
        }

        try {
            $response = Http::timeout(240)
                ->attach('file', $fileContent, $application->original_filename)
                ->post($endpoint, $formFields);
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'error' => 'Lỗi kết nối AI Service (' . $baseUrl . '): ' . $exception->getMessage(),
            ];
        }

        if ($response->successful() == TRUE) {
            return [
                'ok' => true,
                'data' => $response->json(),
            ];
        }

        $errorBody = $response->json();
        $errorMessage = 'AI Service trả về lỗi HTTP ' . $response->status();

        if (is_array($errorBody) == TRUE && isset($errorBody['detail']) == TRUE) {
            $errorMessage = (string) $errorBody['detail'];
        }

        return [
            'ok' => false,
            'error' => $errorMessage,
        ];
    }
}
