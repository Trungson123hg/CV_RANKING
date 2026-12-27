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

        try {
            $response = Http::timeout(120)
                ->attach('file', $fileContent, $application->original_filename)
                ->post($endpoint);
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'error' => 'Không thể kết nối tới AI Service (' . $baseUrl . '). Hãy chắc chắn bạn đã bật Python FastAPI.',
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
