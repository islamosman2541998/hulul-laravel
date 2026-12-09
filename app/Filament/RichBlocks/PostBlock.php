<?php

namespace App\Filament\RichBlocks;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Illuminate\Support\Facades\Storage;

/**
 * Base of the blocks an editor can put inside an article (spec 7.7).
 * Each block lives inside one language's body, so its texts are in that language.
 * Front markup: resources/views/front/post-blocks/{id}.blade.php; dashboard preview: filament/post-blocks/{id}.
 * Values come from the editor, so the views escape everything ({{ }}).
 */
abstract class PostBlock extends RichContentCustomBlock
{
    public static function getLabel(): string
    {
        return __('admin.posts.blocks.'.static::getId());
    }

    public static function getPreviewLabel(array $config): string
    {
        return static::getLabel();
    }

    public static function toPreviewHtml(array $config): ?string
    {
        return view('filament.post-blocks.'.static::getId(), ['c' => $config])->render();
    }

    public static function toHtml(array $config, array $data): ?string
    {
        return view('front.post-blocks.'.static::getId(), ['c' => $config])->render();
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action->modalWidth('2xl')->schema(static::fields());
    }

    /** @return array<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field> */
    abstract protected static function fields(): array;

    /** Public URL of a file uploaded inside a block (public disk). */
    public static function fileUrl(?string $path): ?string
    {
        return filled($path) && ! str_contains($path, '..') ? Storage::disk('public')->url($path) : null;
    }

    protected static function t(string $key): string
    {
        return __('admin.posts.blocks_f.'.$key);
    }

    /** All the blocks, in the order they appear in the editor. */
    public static function all(): array
    {
        return [FigureBlock::class, GalleryBlock::class, VideoBlock::class, ServiceBlock::class, CtaBlock::class, FaqBlock::class];
    }
}
