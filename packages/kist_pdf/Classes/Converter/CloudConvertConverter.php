<?php

declare(strict_types=1);

namespace Kist\Pdf\Converter;

use CloudConvert\CloudConvert;
use CloudConvert\Models\Job;
use CloudConvert\Models\Task;
use GuzzleHttp\Client;

/**
 * Creates the PDF with CloudConvert (task "capture-website", Chrome) — settings of the job as in v12. Every call costs
 * credits.
 */
final readonly class CloudConvertConverter implements ConverterInterface
{
    public function __construct(
        private string $apiKey,
        /** @var array<string, string> */
        private array $headers = [],
    ) {}

    #[\Override]
    public function convert(string $url, int $timeout): string
    {
        if ($this->apiKey === '') {
            throw new ConversionException('No API key of CloudConvert (KIST_PDF_CLOUDCONVERT_API_KEY)', 1764460001);
        }

        try {
            $cloudConvert = new CloudConvert([
                'api_key' => $this->apiKey,
                'http_client' => new Client(['timeout' => $timeout, 'connect_timeout' => 10]),
            ]);

            $capture = (new Task('capture-website', 'capture-kist'))
                ->set('url', $url)
                ->set('output_format', 'pdf')
                ->set('engine', 'chrome')
                ->set('zoom', 1)
                ->set('page_orientation', 'portrait')
                ->set('print_background', true)
                ->set('display_header_footer', false)
                ->set('wait_until', 'load')
                ->set('wait_time', 250)
                ->set('margin_top', 10)
                ->set('margin_bottom', 10);

            if ($this->headers !== []) {
                // Basic auth of staging: option "headers" of capture-website, sent with every request of the page
                $capture->set('headers', $this->headers);
            }

            $job = (new Job())
                ->addTask($capture)
                ->addTask(
                    (new Task('export/url', 'export-kist'))
                        ->set('input', ['capture-kist'])
                        ->set('inline', false)
                        ->set('archive_multiple_files', false),
                );

            $cloudConvert->jobs()->create($job);
            $cloudConvert->jobs()->wait($job);

            if ($job->getStatus() !== Job::STATUS_FINISHED) {
                throw new ConversionException('Job ' . $job->getId() . ' ended with status "' . $job->getStatus() . '": ' . $this->getTaskMessages($job), 1764460002);
            }

            foreach ($job->getExportUrls() as $file) {
                return $cloudConvert->getHttpTransport()->download($file->url)->getContents();
            }
        } catch (ConversionException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new ConversionException('CloudConvert: ' . $exception->getMessage(), 1764460003, $exception);
        }

        throw new ConversionException('Job ' . $job->getId() . ' has no exported file', 1764460004);
    }

    private function getTaskMessages(Job $job): string
    {
        $messages = [];

        foreach ($job->getTasks() ?? [] as $task) {
            if ($task->getMessage() !== null && $task->getMessage() !== '') {
                $messages[] = $task->getName() . ': ' . $task->getMessage();
            }
        }

        return implode('; ', $messages);
    }
}
