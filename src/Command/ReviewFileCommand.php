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

class ReviewFileCommand extends Command
{
    protected static $defaultName = 'review:file';
    private const SCORE_EXCELLENT_THRESHOLD = 80;
    private const SCORE_GOOD_THRESHOLD = 60;
    private const DEFAULT_FORMAT = 'text';
    private const VALID_FORMATS = [
        ReviewFormatter::FORMAT_TEXT,
        ReviewFormatter::FORMAT_JSON,
        ReviewFormatter::FORMAT_MARKDOWN,
    ];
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
            ->setDescription('Review a single file with AI')
            ->addArgument('file', InputArgument::REQUIRED, 'File path to review')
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

        $filePath = $input->getArgument('file');
        if (!is_string($filePath) || !file_exists($filePath)) {
            $io->error("File not found: {$filePath}");
            return Command::FAILURE;
        }

        $io->title("Reviewing: {$filePath}");

        $code = file_get_contents($filePath);
        if ($code === false) {
            $io->error("Failed to read file: {$filePath}");
            return Command::FAILURE;
        }

        $language = $this->analyzer->detectLanguage($filePath);
        $io->text("Detected language: <info>{$language}</info>");

        $io->text('Loading guidelines...');
        $guidelines = $this->guidelineLoader->loadForLanguage($language);
        $io->text(sprintf('Loaded <info>%d</info> guideline(s)', count($guidelines)));

        $io->text('Analyzing with Claude AI...');
        try {
            $reviewResult = $this->claude->reviewCode($filePath, $code, $guidelines);
        } catch (\Exception $e) {
            $io->error('Failed to analyze code: ' . $e->getMessage());
            return Command::FAILURE;
        }

        $format = $input->getOption('format');
        if (!is_string($format) || !in_array($format, self::VALID_FORMATS, true)) {
            $io->warning("Invalid format '{$format}', using default: " . self::DEFAULT_FORMAT);
            $format = self::DEFAULT_FORMAT;
        }

        $formattedResult = $this->formatter->format($reviewResult, $format);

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

        $this->displaySummary($io, $reviewResult);

        return Command::SUCCESS;
    }

    /** @param array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} $reviewResult Review data */
    private function displaySummary(
        SymfonyStyle $io,
        array $reviewResult
    ): void {
        $io->section('Summary');

        $issues = $reviewResult['issues'];
        $critical = count(array_filter($issues, static fn($i) => ($i['severity'] ?? '') === 'critical'));
        $warnings = count(array_filter($issues, static fn($i) => ($i['severity'] ?? '') === 'warning'));
        $suggestions = count(array_filter($issues, static fn($i) => ($i['severity'] ?? '') === 'suggestion'));

        $io->table(
            ['Severity', 'Count'],
            [
                ['Critical', $critical],
                ['Warning', $warnings],
                ['Suggestion', $suggestions],
                ['Total', count($issues)],
            ]
        );

        $score = $reviewResult['overall_score'];
        $scoreColor = $this->getScoreColor($score);
        $io->text("Overall Score: <{$scoreColor}>{$score}/100</{$scoreColor}>");
    }

    private function getScoreColor(
        int $score
    ): string {
        return match (true) {
            $score >= self::SCORE_EXCELLENT_THRESHOLD => 'info',
            $score >= self::SCORE_GOOD_THRESHOLD => 'comment',
            default => 'error',
        };
    }
}
