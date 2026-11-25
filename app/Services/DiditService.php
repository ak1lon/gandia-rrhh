<?php

namespace App\Services;

use App\Exceptions\DiditUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Throwable;

class DiditService
{
    /**
     * @return array{
     *     request_id: ?string,
     *     status: string,
     *     warnings: list<array{risk: string, log_type: ?string, short_description: ?string, long_description: ?string}>,
     *     calidad_frente: ?array{focus: ?float, brightness: ?float, resolution: ?float, overall: ?float, is_document_fully_visible: ?bool, brightness_issue: ?string},
     *     calidad_dorso: ?array{focus: ?float, brightness: ?float, resolution: ?float, overall: ?float, is_document_fully_visible: ?bool, brightness_issue: ?string},
     *     numero_documento: ?string,
     *     error_code: ?string,
     *     http_status: int,
     *     raw: array<string, mixed>
     * }
     */
    public function verificarDocumento(UploadedFile $frente, UploadedFile $dorso, string $vendorData): array
    {
        $frenteBytes = file_get_contents($frente->getRealPath());
        $dorsoBytes = file_get_contents($dorso->getRealPath());

        if ($frenteBytes === false || $dorsoBytes === false) {
            throw new DiditUnavailableException('No se pudieron leer las imágenes cargadas. Reintentá en unos minutos.');
        }

        $frenteNombre = $frente->getClientOriginalName() ?: 'front.jpg';
        $dorsoNombre = $dorso->getClientOriginalName() ?: 'back.jpg';
        $frenteMime = $frente->getMimeType() ?: ($frente->getClientMimeType() ?: 'image/jpeg');
        $dorsoMime = $dorso->getMimeType() ?: ($dorso->getClientMimeType() ?: 'image/jpeg');

        [$payload, $httpStatus] = $this->enviarMultipart(
            '/id-verification/',
            [
                ['name' => 'front_image', 'contents' => $frenteBytes, 'filename' => $frenteNombre, 'mime' => $frenteMime],
                ['name' => 'back_image', 'contents' => $dorsoBytes, 'filename' => $dorsoNombre, 'mime' => $dorsoMime],
            ],
            [
                'save_api_request' => 'true',
                'vendor_data' => $vendorData,
            ],
        );

        return $this->normalizarRespuesta($payload, $httpStatus);
    }

    /**
     * @return array{
     *     request_id: ?string,
     *     status: string,
     *     score: ?float,
     *     face_quality: ?float,
     *     face_luminance: ?float,
     *     warnings: list<array{risk: string, log_type: ?string, short_description: ?string, long_description: ?string}>,
     *     error_code: ?string,
     *     http_status: int,
     *     raw: array<string, mixed>
     * }
     */
    public function verificarLiveness(UploadedFile $selfie, string $vendorData): array
    {
        $selfieBytes = file_get_contents($selfie->getRealPath());
        if ($selfieBytes === false) {
            throw new DiditUnavailableException('No se pudo leer la foto biométrica cargada. Reintentá en unos minutos.');
        }

        $selfieNombre = $selfie->getClientOriginalName() ?: 'selfie.jpg';
        $selfieMime = $selfie->getMimeType() ?: ($selfie->getClientMimeType() ?: 'image/jpeg');

        [$payload, $httpStatus] = $this->enviarMultipart(
            '/passive-liveness/',
            [
                ['name' => 'user_image', 'contents' => $selfieBytes, 'filename' => $selfieNombre, 'mime' => $selfieMime],
            ],
            [
                'save_api_request' => 'true',
                'vendor_data' => $vendorData,
            ],
        );

        $liveness = is_array($payload['liveness'] ?? null) ? $payload['liveness'] : [];
        $errorCode = $this->extraerErrorCode($payload, $liveness, $httpStatus, 'LIVENESS_FAILED');
        $status = (string) ($liveness['status'] ?? ($httpStatus >= 400 ? 'Declined' : 'Unknown'));
        $warnings = $this->extraerWarnings($liveness, $payload, $errorCode);
        $requestId = $payload['request_id'] ?? $liveness['request_id'] ?? null;

        return [
            'request_id' => is_scalar($requestId) && (string) $requestId !== '' ? (string) $requestId : null,
            'status' => $status,
            'score' => is_numeric($liveness['score'] ?? null) ? (float) $liveness['score'] : null,
            'face_quality' => is_numeric($liveness['face_quality'] ?? null) ? (float) $liveness['face_quality'] : null,
            'face_luminance' => is_numeric($liveness['face_luminance'] ?? null) ? (float) $liveness['face_luminance'] : null,
            'warnings' => $warnings,
            'error_code' => $errorCode,
            'http_status' => $httpStatus,
            'raw' => $payload,
        ];
    }

    /**
     * @return array{
     *     request_id: ?string,
     *     status: string,
     *     score: ?float,
     *     warnings: list<array{risk: string, log_type: ?string, short_description: ?string, long_description: ?string}>,
     *     error_code: ?string,
     *     http_status: int,
     *     raw: array<string, mixed>
     * }
     */
    public function verificarFaceMatch(
        UploadedFile $selfie,
        string $refImageBytes,
        string $refImageName,
        string $refImageMime,
        string $vendorData,
    ): array {
        $selfieBytes = file_get_contents($selfie->getRealPath());
        if ($selfieBytes === false || $refImageBytes === '') {
            throw new DiditUnavailableException('No se pudieron leer las imágenes para comparar el rostro. Reintentá en unos minutos.');
        }

        $selfieNombre = $selfie->getClientOriginalName() ?: 'selfie.jpg';
        $selfieMime = $selfie->getMimeType() ?: ($selfie->getClientMimeType() ?: 'image/jpeg');

        [$payload, $httpStatus] = $this->enviarMultipart(
            '/face-match/',
            [
                ['name' => 'user_image', 'contents' => $selfieBytes, 'filename' => $selfieNombre, 'mime' => $selfieMime],
                ['name' => 'ref_image', 'contents' => $refImageBytes, 'filename' => $refImageName, 'mime' => $refImageMime],
            ],
            [
                'save_api_request' => 'true',
                'vendor_data' => $vendorData,
            ],
        );

        $faceMatch = is_array($payload['face_match'] ?? null) ? $payload['face_match'] : [];
        $errorCode = $this->extraerErrorCode($payload, $faceMatch, $httpStatus, 'FACE_MATCH_FAILED');
        $status = (string) ($faceMatch['status'] ?? ($httpStatus >= 400 ? 'Declined' : 'Unknown'));
        $warnings = $this->extraerWarnings($faceMatch, $payload, $errorCode);
        $requestId = $payload['request_id'] ?? $faceMatch['request_id'] ?? null;

        return [
            'request_id' => is_scalar($requestId) && (string) $requestId !== '' ? (string) $requestId : null,
            'status' => $status,
            'score' => is_numeric($faceMatch['score'] ?? null) ? (float) $faceMatch['score'] : null,
            'warnings' => $warnings,
            'error_code' => $errorCode,
            'http_status' => $httpStatus,
            'raw' => $payload,
        ];
    }

    /**
     * @param  list<array{name: string, contents: string, filename: string, mime: string}>  $files
     * @param  array<string, string>  $fields
     * @return array{0: array<string, mixed>, 1: int}
     */
    private function enviarMultipart(string $endpoint, array $files, array $fields): array
    {
        $apiKey = trim((string) config('services.didit.api_key'));
        $baseUrl = rtrim((string) config('services.didit.base_url', 'https://verification.didit.me/v3'), '/');
        $timeout = (int) config('services.didit.timeout', 30);
        $connectTimeout = (int) config('services.didit.connect_timeout', 10);

        if ($apiKey === '') {
            throw new DiditUnavailableException('El servicio de verificación de identidad no está disponible temporalmente. Reintentá en unos minutos.');
        }

        try {
            $request = Http::withHeaders(['x-api-key' => $apiKey])
                ->timeout($timeout)
                ->connectTimeout($connectTimeout)
                ->retry(
                    2,
                    250,
                    function (Throwable $exception): bool {
                        if ($exception instanceof ConnectionException) {
                            return true;
                        }

                        if ($exception instanceof RequestException) {
                            return $exception->response->serverError();
                        }

                        return false;
                    },
                    throw: false
                );

            foreach ($files as $file) {
                $request = $request->attach(
                    $file['name'],
                    $file['contents'],
                    $file['filename'],
                    ['Content-Type' => $file['mime']],
                );
            }

            $response = $request->post("{$baseUrl}{$endpoint}", $fields);
        } catch (Throwable $e) {
            throw new DiditUnavailableException(
                'El servicio de verificación de identidad no está disponible temporalmente. Reintentá en unos minutos.'
            );
        }

        if ($response->serverError() || in_array($response->status(), [401, 403, 404], true)) {
            throw new DiditUnavailableException(
                'El servicio de verificación de identidad no está disponible temporalmente. Reintentá en unos minutos.'
            );
        }

        /** @var array<string, mixed> $payload */
        $payload = is_array($response->json()) ? $response->json() : [];

        return [$payload, $response->status()];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     request_id: ?string,
     *     status: string,
     *     warnings: list<array{risk: string, log_type: ?string, short_description: ?string, long_description: ?string}>,
     *     calidad_frente: ?array{focus: ?float, brightness: ?float, resolution: ?float, overall: ?float, is_document_fully_visible: ?bool, brightness_issue: ?string},
     *     calidad_dorso: ?array{focus: ?float, brightness: ?float, resolution: ?float, overall: ?float, is_document_fully_visible: ?bool, brightness_issue: ?string},
     *     numero_documento: ?string,
     *     error_code: ?string,
     *     http_status: int,
     *     raw: array<string, mixed>
     * }
     */
    private function normalizarRespuesta(array $payload, int $httpStatus): array
    {
        $verificacion = is_array($payload['id_verification'] ?? null) ? $payload['id_verification'] : [];

        $errorCode = $this->extraerErrorCode($payload, $verificacion, $httpStatus);
        $status = (string) ($verificacion['status'] ?? ($httpStatus >= 400 ? 'Declined' : 'Unknown'));
        $warnings = $this->extraerWarnings($verificacion, $payload, $errorCode);

        $frenteScoreRaw = $verificacion['front_image_quality_score'] ?? $payload['front_image_quality_score'] ?? null;
        $dorsoScoreRaw = $verificacion['back_image_quality_score'] ?? $payload['back_image_quality_score'] ?? null;

        $docNum = $verificacion['document_number']
            ?? $verificacion['personal_number']
            ?? $payload['document_number']
            ?? $payload['personal_number']
            ?? null;

        $numeroDocumento = is_scalar($docNum) && trim((string) $docNum) !== '' ? trim((string) $docNum) : null;

        $requestId = $payload['request_id'] ?? $verificacion['request_id'] ?? null;

        return [
            'request_id' => is_scalar($requestId) && (string) $requestId !== '' ? (string) $requestId : null,
            'status' => $status,
            'warnings' => $warnings,
            'calidad_frente' => $this->normalizarCalidad($frenteScoreRaw),
            'calidad_dorso' => $this->normalizarCalidad($dorsoScoreRaw),
            'numero_documento' => $numeroDocumento,
            'error_code' => $errorCode,
            'http_status' => $httpStatus,
            'raw' => $payload,
        ];
    }

    /**
     * @return ?array{focus: ?float, brightness: ?float, resolution: ?float, overall: ?float, is_document_fully_visible: ?bool, brightness_issue: ?string}
     */
    private function normalizarCalidad(mixed $score): ?array
    {
        if (is_numeric($score)) {
            return [
                'focus' => null,
                'brightness' => null,
                'resolution' => null,
                'overall' => (float) $score,
                'is_document_fully_visible' => null,
                'brightness_issue' => null,
            ];
        }

        if (! is_array($score) || $score === []) {
            return null;
        }

        $focus = $score['focus'] ?? $score['focus_score'] ?? $score['sharpness'] ?? null;
        $brightness = $score['brightness'] ?? $score['brightness_score'] ?? null;
        $resolution = $score['resolution'] ?? $score['resolution_score'] ?? null;
        $overall = $score['overall'] ?? $score['overall_score'] ?? null;
        $fullyVisible = $score['is_document_fully_visible'] ?? $score['fully_visible'] ?? null;
        $brightnessIssue = $score['brightness_issue'] ?? null;

        return [
            'focus' => is_numeric($focus) ? (float) $focus : null,
            'brightness' => is_numeric($brightness) ? (float) $brightness : null,
            'resolution' => is_numeric($resolution) ? (float) $resolution : null,
            'overall' => is_numeric($overall) ? (float) $overall : null,
            'is_document_fully_visible' => is_bool($fullyVisible) ? $fullyVisible : null,
            'brightness_issue' => is_string($brightnessIssue) ? $brightnessIssue : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $seccion
     * @param  array<string, mixed>  $payload
     * @return list<array{risk: string, log_type: ?string, short_description: ?string, long_description: ?string}>
     */
    private function extraerWarnings(array $seccion, array $payload, ?string $errorCode): array
    {
        $rawWarnings = $seccion['warnings'] ?? $payload['warnings'] ?? [];
        $warnings = [];
        if (is_array($rawWarnings)) {
            foreach ($rawWarnings as $item) {
                if (is_array($item) && isset($item['risk'])) {
                    $warnings[] = [
                        'risk' => strtoupper(trim((string) $item['risk'])),
                        'log_type' => isset($item['log_type']) ? (string) $item['log_type'] : null,
                        'short_description' => isset($item['short_description']) ? (string) $item['short_description'] : null,
                        'long_description' => isset($item['long_description']) ? (string) $item['long_description'] : null,
                    ];
                } elseif (is_string($item) && trim($item) !== '') {
                    $warnings[] = [
                        'risk' => strtoupper(trim($item)),
                        'log_type' => 'error',
                        'short_description' => null,
                        'long_description' => null,
                    ];
                }
            }
        }

        if ($errorCode !== null && ! collect($warnings)->contains('risk', $errorCode)) {
            $warnings[] = [
                'risk' => $errorCode,
                'log_type' => 'error',
                'short_description' => isset($payload['detail']) && is_string($payload['detail']) ? $payload['detail'] : null,
                'long_description' => null,
            ];
        }

        return $warnings;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $verificacion
     */
    private function extraerErrorCode(
        array $payload,
        array $verificacion,
        int $httpStatus,
        string $defaultClientError = 'COULD_NOT_RECOGNIZE_DOCUMENT',
    ): ?string {
        $candidates = [
            $payload['error_code'] ?? null,
            $payload['code'] ?? null,
            is_array($payload['error'] ?? null) ? ($payload['error']['code'] ?? $payload['error']['type'] ?? null) : ($payload['error'] ?? null),
            $verificacion['error_code'] ?? null,
            $payload['detail'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $trimmed = trim($candidate);
            if (preg_match('/^[A-Z0-9_]{4,}$/', strtoupper($trimmed)) === 1) {
                return strtoupper($trimmed);
            }

            if (preg_match('/\b([A-Z][A-Z0-9_]{4,})\b/', $trimmed, $m) === 1) {
                return $m[1];
            }
        }

        if ($httpStatus >= 400 && $httpStatus < 500) {
            return $defaultClientError;
        }

        return null;
    }
}
