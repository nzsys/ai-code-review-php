<?php declare(strict_types=1);

namespace CodeReview\Command;

use CodeReview\Service\ClaudeApiClient;
use CodeReview\Service\ClaudeApiClientFactory;
use CodeReview\Service\CodeAnalyzer;
use CodeReview\Service\GuidelineLoader;
use CodeReview\Service\ReviewFormatter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ReviewDiffCommand extends Command
{
    protected static $defaultName = 'review:diff';
    private const DEFAULT_RANGE = 'HEAD~1..HEAD';
    private const DEFAULT_FORMAT = 'text';
    private const VALID_FORMATS = [
        ReviewFormatter::FORMAT_TEXT,
        ReviewFormatter::FORMAT_JSON,
        ReviewFormatter::FORMAT_MARKDOWN,
    ];
    private const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE;
    private ClaudeApiClient $claude;
    private CodeAnalyzer $analyzer;
    private GuidelineLoader $guidelineLoader;
    private ReviewFormatter $formatter;

    public function __construct()
    {
        parent::__construct();

        $config = ClaudeApiClientFactory::loadYamlConfig(__DIR__ . '/../../config/config.yaml');
        $this->claude = ClaudeApiClientFactory::createFromConfig($config);
        $this->analyzer = new CodeAnalyzer();
        $this->guidelineLoader = new GuidelineLoader();
        $this->formatter = new ReviewFormatter();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Review Git diff changes')
            ->addArgument(
                'range',
                InputArgument::OPTIONAL,
                'Git diff range (e.g., HEAD~1..HEAD)',
                self::DEFAULT_RANGE
            )
            ->addOption(
                'format',
                'f',
                InputOption::VALUE_OPTIONAL,
                'Output format (text|json|markdown)',
                self::DEFAULT_FORMAT
            )
            ->addOption('output', 'o', InputOption::VALUE_OPTIONAL, 'Output file path');
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $range = $input->getArgument('range');
        if (!is_string($range)) {
            $range = self::DEFAULT_RANGE;
        }

        $io->title("Reviewing Git diff: {$range}");

        $changedFiles = $this->getChangedFiles($range);

        if ($changedFiles === null) {
            $io->error('Failed to get Git diff. Make sure you are in a Git repository.');
            return Command::FAILURE;
        }

        if (empty($changedFiles)) {
            $io->warning('No files changed in the specified range.');
            return Command::SUCCESS;
        }

        $io->text(sprintf('Found <info>%d</info> changed file(s)', count($changedFiles)));

        $allResults = $this->reviewChangedFiles($io, $changedFiles);

        if (empty($allResults)) {
            $io->warning('No files were reviewed.');
            return Command::SUCCESS;
        }

        $format = $input->getOption('format');
        if (!is_string($format) || !in_array($format, self::VALID_FORMATS, true)) {
            $io->warning("Invalid format '{$format}', using default: " . self::DEFAULT_FORMAT);
            $format = self::DEFAULT_FORMAT;
        }

        $formattedResult = $this->formatAllResults($allResults, $format);

        $outputFile = $input->getOption('output');
        if (is_string($outputFile) && $outputFile !== '') {
            $written = file_put_contents($outputFile, $formattedResult);
            if ($written === false) {
                $io->error("Failed to write to file: {$outputFile}");
                return Command::FAILURE;
            }
            $io->success("Review saved to: {$outputFile}");
        } else {
            $io->section('Review Results');
            $output->writeln($formattedResult);
        }

        $this->displayOverallSummary($io, $allResults);

        return Command::SUCCESS;
    }

    /** @return array<int, string>|null List of file paths or null on error */
    private function getChangedFiles(
        string $range
    ): ?array {
        if (!preg_match('/^[a-zA-Z0-9._~^-]+$/', $range)) {
            return null;
        }

        $diffCommand = "git diff " . escapeshellarg($range) . " --name-only";
        exec($diffCommand, $changedFiles, $returnCode);

        if ($returnCode !== 0) {
            return null;
        }

        return $changedFiles;
    }

    /**
     * @param array<int, string> $changedFiles List of file paths
     * @return array<int, array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int, file: string}> Review results
     */
    private function reviewChangedFiles(
        SymfonyStyle $io,
        array $changedFiles
    ): array {
        $allResults = [];

        foreach ($changedFiles as $file) {
            if (!file_exists($file)) {
                continue;
            }

            $language = $this->analyzer->detectLanguage($file);
            if ($language === 'unknown') {
                continue;
            }

            $io->text("Reviewing: <comment>{$file}</comment>");

            $code = file_get_contents($file);
            if ($code === false) {
                $io->warning("Failed to read file: {$file}");
                continue;
            }

            $guidelines = $this->guidelineLoader->loadForLanguage($language);

            try {
                $reviewResult = $this->claude->reviewCode($file, $code, $guidelines);
                $reviewResult['file'] = $file;
                $allResults[] = $reviewResult;
            } catch (\Exception $e) {
                $io->warning("Skipped {$file}: " . $e->getMessage());
            }
        }

        return $allResults;
    }

    /**
     * @param array<int, array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int, file: string}> $results Review results
     * @throws \RuntimeException If JSON encoding fails
     */
    private function formatAllResults(
        array $results,
        string $format
    ): string {
        if ($format === ReviewFormatter::FORMAT_JSON) {
            $encoded = json_encode($results, self::JSON_FLAGS);
            if ($encoded === false) {
                throw new \RuntimeException('Failed to encode results as JSON: ' . json_last_error_msg());
            }
            return $encoded;
        }

        $output = '';
        foreach ($results as $result) {
            $output .= "## File: {$result['file']}\n\n";

            $reviewResult = [
                'summary' => $result['summary'],
                'issues' => $result['issues'],
                'positive_points' => $result['positive_points'],
                'overall_score' => $result['overall_score'],
            ];

            $output .= $this->formatter->format($reviewResult, $format);
            $output .= "\n\n---\n\n";
        }

        return $output;
    }

    /** @param array<int, array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int, file: string}> $results Review results */
    private function displayOverallSummary(
        SymfonyStyle $io,
        array $results
    ): void {
        $io->section('Overall Summary');

        $totalCritical = 0;
        $totalWarnings = 0;
        $totalSuggestions = 0;
        $totalIssues = 0;

        foreach ($results as $result) {
            $issues = $result['issues'];
            $totalIssues += count($issues);
            $totalCritical += count(array_filter($issues, fn($i) => ($i['severity'] ?? '') === 'critical'));
            $totalWarnings += count(array_filter($issues, fn($i) => ($i['severity'] ?? '') === 'warning'));
            $totalSuggestions += count(array_filter($issues, fn($i) => ($i['severity'] ?? '') === 'suggestion'));
        }

        $io->table(
            ['Metric', 'Count'],
            [
                ['Files Reviewed', count($results)],
                ['Total Issues', $totalIssues],
                ['Critical', $totalCritical],
                ['Warnings', $totalWarnings],
                ['Suggestions', $totalSuggestions],
            ]
        );
    }
}
