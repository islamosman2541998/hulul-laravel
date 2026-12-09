<?php

namespace App\Filament\Support\Editor;

use App\Filament\RichBlocks\PostBlock;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;

/** The article editor (spec 7.7): headings, formatting, brand colors, links with options, images, tables and Hulul blocks. */
class PostEditor
{
    public static function make(string $field, string $label): RichEditor
    {
        return RichEditor::make($field)->label($label)
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'textColor', 'link'],
                ['h2', 'h3'],
                ['alignStart', 'alignCenter', 'alignEnd'],
                ['blockquote', 'bulletList', 'orderedList', 'table'],
                ['attachFiles', 'customBlocks'],
                ['undo', 'redo'],
            ])
            ->textColors(self::colors())
            ->plugins([LinkOptionsPlugin::make()])
            ->customBlocks(PostBlock::all())
            ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('posts/content')->fileAttachmentsVisibility('public')
            ->extraInputAttributes(['style' => 'min-height: 22rem']);
    }

    /** Hulul's text colors; the front maps them to its own CSS (the site is dark, the dashboard light). */
    public static function colors(): array
    {
        return [
            'gold' => TextColor::make(__('admin.posts.colors.gold'), '#B58E00', '#F2BF04'),
            'mint' => TextColor::make(__('admin.posts.colors.mint'), '#159C83', '#54E0C5'),
            'muted' => TextColor::make(__('admin.posts.colors.muted'), '#64748B', '#94A3B8'),
        ];
    }
}
