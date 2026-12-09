<?php

namespace App\Filament\Support\Editor;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * The editor's link button with two options (spec 7.7): open in a new tab, and nofollow.
 * Replaces Filament's own "link" tool (same name), keeping its behaviour.
 */
class LinkOptionsPlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return new static;
    }

    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    public function getTipTapJsExtensions(): array
    {
        return [];
    }

    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('link')
                ->label(__('filament-forms::components.rich_editor.tools.link'))
                ->action('hululLink', '{ url: $getEditor().getAttributes(\'link\')?.href, newTab: $getEditor().getAttributes(\'link\')?.target === \'_blank\', nofollow: ($getEditor().getAttributes(\'link\')?.rel ?? \'\').includes(\'nofollow\') }')
                ->toggle()
                ->activeKey('link')
                ->icon(Heroicon::Link),
        ];
    }

    public function getEditorActions(): array
    {
        return [
            Action::make('hululLink')
                ->label(__('filament-forms::components.rich_editor.actions.link.label'))
                ->modalHeading(__('filament-forms::components.rich_editor.actions.link.modal.heading'))
                ->modalWidth(Width::Large)
                ->fillForm(fn (array $arguments): array => [
                    'url' => $arguments['url'] ?? null,
                    'newTab' => $arguments['newTab'] ?? false,
                    'nofollow' => $arguments['nofollow'] ?? false,
                ])
                ->schema([
                    TextInput::make('url')->label(__('filament-forms::components.rich_editor.actions.link.modal.form.url.label'))->inputMode('url'),
                    Checkbox::make('newTab')->label(__('filament-forms::components.rich_editor.actions.link.modal.form.should_open_in_new_tab.label')),
                    Checkbox::make('nofollow')->label(__('admin.posts.link_nofollow'))->helperText(__('admin.posts.link_nofollow_help')),
                ])
                ->action(function (array $arguments, array $data, RichEditor $component): void {
                    $single = ($arguments['editorSelection']['head'] ?? null) === ($arguments['editorSelection']['anchor'] ?? null);
                    $extend = $single ? [EditorCommand::make('extendMarkRange', arguments: ['link'])] : [];

                    if (blank($data['url'] ?? null)) {
                        $component->runCommands([...$extend, EditorCommand::make('unsetLink')], editorSelection: $arguments['editorSelection']);

                        return;
                    }

                    $rel = trim(($data['nofollow'] ? 'nofollow ' : '').($data['newTab'] ? 'noopener' : ''));
                    $component->runCommands([...$extend, EditorCommand::make('setLink', arguments: [[
                        'href' => $data['url'],
                        'target' => $data['newTab'] ? '_blank' : null,
                        'rel' => $rel !== '' ? $rel : null,
                    ]])], editorSelection: $arguments['editorSelection']);
                }),
        ];
    }
}
