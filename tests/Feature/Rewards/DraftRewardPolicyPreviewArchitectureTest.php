<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

final class DraftRewardPolicyPreviewArchitectureTest extends TestCase
{
    public function test_evaluator_is_read_only_integer_only_and_does_not_call_live_services(): void
    {
        $source = file_get_contents(app_path('Services/Rewards/DraftRewardPolicyPreviewEvaluator.php'));
        self::assertNotFalse($source);

        foreach (['->save(', '::create(', '::updateOrCreate(', '::insert', 'DB::transaction',
            'RewardProgramPolicyService', 'RewardSafetyGateService', 'RewardProgramPolicyResolver',
            'CompletedOrderGrantService', 'float'] as $forbidden) {
            self::assertStringNotContainsString($forbidden, $source, $forbidden);
        }
        self::assertStringContainsString('intdiv(', $source);
    }

    public function test_no_live_runtime_file_references_preview_evaluator(): void
    {
        $roots = [
            base_path('routes'), app_path('Http/Controllers'), app_path('Listeners'),
            app_path('Console/Commands'), app_path('Console/Kernel.php'),
        ];
        $checked = 0;
        foreach ($roots as $root) {
            if (is_file($root)) {
                $this->assertUnwired($root);
                ++$checked;
                continue;
            }
            if (! is_dir($root)) {
                continue;
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $this->assertUnwired($file->getPathname());
                    ++$checked;
                }
            }
        }
        self::assertGreaterThan(0, $checked);
    }

    private function assertUnwired(string $path): void
    {
        $source = file_get_contents($path);
        self::assertNotFalse($source);
        self::assertStringNotContainsString('DraftRewardPolicyPreviewEvaluator', $source, $path);
    }
}
