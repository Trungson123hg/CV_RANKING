<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Candidate;

class ApplicationAnalyzerService
{
    public function analyze(Application $application): array
    {
        $application->load('job');
        $application->status = 'processing';
        $application->error_message = null;
        $application->save();

        $client = new AiServiceClient();
        $result = $client->analyzeCv($application);

        if ($result['ok'] == TRUE) {
            $data = $result['data'];
            $rawText = '';
            $cvLanguage = 'unknown';
            $parsedJson = null;
            $aiSummary = null;
            $parseWarning = null;
            $skillScore = null;
            $semanticScore = null;
            $expScore = null;
            $matchScore = null;

            if (isset($data['raw_text']) == TRUE) {
                $rawText = (string) $data['raw_text'];
            }

            if (isset($data['cv_language']) == TRUE) {
                $cvLanguage = (string) $data['cv_language'];
            }

            if (isset($data['parsed_json']) == TRUE && is_array($data['parsed_json']) == TRUE) {
                $parsedJson = $data['parsed_json'];
            }

            if (isset($data['ai_summary']) == TRUE && trim((string) $data['ai_summary']) != '') {
                $aiSummary = (string) $data['ai_summary'];
            }

            if (isset($data['parse_warning']) == TRUE && trim((string) $data['parse_warning']) != '') {
                $parseWarning = (string) $data['parse_warning'];
            }

            if (isset($data['skill_score']) == TRUE && $data['skill_score'] !== null) {
                $skillScore = (float) $data['skill_score'];
            }

            if (isset($data['semantic_score']) == TRUE && $data['semantic_score'] !== null) {
                $semanticScore = (float) $data['semantic_score'];
            }

            if (isset($data['exp_score']) == TRUE && $data['exp_score'] !== null) {
                $expScore = (float) $data['exp_score'];
            }

            if (isset($data['match_score']) == TRUE && $data['match_score'] !== null) {
                $matchScore = (float) $data['match_score'];
            }

            $application->raw_text = $rawText;
            $application->cv_language = $cvLanguage;
            $application->parsed_json = $parsedJson;
            $application->ai_summary = $aiSummary;
            $application->skill_score = $skillScore;
            $application->semantic_score = $semanticScore;
            $application->exp_score = $expScore;
            $application->match_score = $matchScore;
            $application->status = 'completed';
            $application->error_message = $parseWarning;
            $application->save();

            if ($parsedJson != null) {
                $this->syncCandidateFromParsedJson($application, $parsedJson);
            }

            return [
                'ok' => true,
            ];
        }

        $application->status = 'failed';
        $application->error_message = $result['error'];
        $application->save();

        return [
            'ok' => false,
            'error' => $result['error'],
        ];
    }

    private function syncCandidateFromParsedJson(Application $application, array $parsedJson): void
    {
        $fullName = '';
        $email = null;
        $phone = null;

        if (isset($parsedJson['full_name']) == TRUE) {
            $fullName = trim((string) $parsedJson['full_name']);
        }

        if (isset($parsedJson['email']) == TRUE && trim((string) $parsedJson['email']) != '') {
            $email = trim((string) $parsedJson['email']);
        }

        if (isset($parsedJson['phone']) == TRUE && trim((string) $parsedJson['phone']) != '') {
            $phone = trim((string) $parsedJson['phone']);
        }

        if ($fullName == '' && $email == null && $phone == null) {
            return;
        }

        $candidate = null;

        if ($application->candidate_id != null) {
            $candidate = Candidate::find($application->candidate_id);
        }

        if ($candidate == null && $email != null) {
            $candidate = Candidate::where('email', $email)->first();
        }

        if ($candidate == null) {
            $candidate = Candidate::create([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
            ]);
        } else {
            if ($fullName != '') {
                $candidate->full_name = $fullName;
            }
            if ($email != null) {
                $candidate->email = $email;
            }
            if ($phone != null) {
                $candidate->phone = $phone;
            }
            $candidate->save();
        }

        $application->candidate_id = $candidate->id;
        $application->save();
    }
}
