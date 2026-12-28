<?php

namespace LaraZeus\DynamicDashboard;

use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use LaraZeus\DynamicDashboard\Contracts\Widget;

trait Configuration
{
    protected Closure | string $defaultLayout = 'new-page';

    protected array | Closure $extraWidgetTabs = [];

    protected Tab | array | Closure | null $defaultOptionsTab = null;

    protected array | int | Closure | null $blockPickerColumns = null;

    protected Width | string | Closure | null $blockPickerWidth = null;

    public function setDefaultLayout(Closure | string $layout): static
    {
        $this->defaultLayout = $layout;

        return $this;
    }

    public function getDefaultLayout(): Closure | string
    {
        return $this->evaluate($this->defaultLayout);
    }

    public function extraWidgetTabs(array | Closure $tabs): static
    {
        $this->extraWidgetTabs = $tabs;

        return $this;
    }

    /**
     * @return array<int, Tab>
     */
    public function getExtraWidgetTabs(?Widget $widget = null): array
    {
        $tabs = $this->evaluate(
            $this->extraWidgetTabs,
            namedInjections: [
                'widget' => $widget,
            ],
            typedInjections: $widget !== null ? [
                Widget::class => $widget,
            ] : [],
        );

        if (! is_array($tabs)) {
            return [];
        }

        return array_values(array_map(
            fn (Tab $tab): Tab => $tab->getClone(),
            $tabs,
        ));
    }

    public function defaultOptionsTab(Tab | array | Closure | null $tab): static
    {
        $this->defaultOptionsTab = $tab;

        return $this;
    }

    public function getDefaultOptionsTab(?Widget $widget = null, ?Tab $tab = null, array $schema = []): Tab | array | null
    {
        $result = $this->evaluate(
            $this->defaultOptionsTab,
            namedInjections: [
                'widget' => $widget,
                'tab' => $tab,
                'schema' => $schema,
            ],
            typedInjections: array_filter([
                Widget::class => $widget,
                Tab::class => $tab,
            ]),
        );

        if ($result instanceof Tab) {
            return $result === $tab ? $result : $result->getClone();
        }

        if (is_array($result)) {
            return array_map(
                fn (mixed $component): mixed => $component instanceof Component ? $component->getClone() : $component,
                $result,
            );
        }

        return null;
    }

    /**
     * @param  array<string, int | Closure | null> | int | Closure | null  $columns
     */
    public function blockPickerColumns(array | int | Closure | null $columns = 2): static
    {
        $this->blockPickerColumns = $columns;

        return $this;
    }

    /**
     * @return array<string, int | Closure | null> | int | null
     */
    public function getBlockPickerColumns(): array | int | null
    {
        return $this->evaluate($this->blockPickerColumns);
    }

    public function blockPickerWidth(Width | string | Closure | null $width): static
    {
        $this->blockPickerWidth = $width;

        return $this;
    }

    public function getBlockPickerWidth(): Width | string | null
    {
        return $this->evaluate($this->blockPickerWidth);
    }
}
