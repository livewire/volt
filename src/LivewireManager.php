<?php

namespace Livewire\Volt;

use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Exceptions\MissingRulesException;
use Livewire\LivewireManager as BaseLivewireManager;
use Livewire\Volt\Actions\InitializeState;
use Livewire\Volt\Support\Reflection;

class LivewireManager extends BaseLivewireManager
{
    /**
     * {@inheritDoc}
     */
    public function mount($name, $params = [], $key = null, $slots = [])
    {
        $params = is_string($params) ? [] : $params;

        try {
            InitializeState::$currentMountParameters = array_keys($params);

            return parent::mount($name, $params, $key, $slots);
        } finally {
            InitializeState::$currentMountParameters = [];
        }
    }

    /**
     * {@inheritDoc}
     */
    public function update($snapshot, $diff, $calls)
    {
        try {
            return parent::update($snapshot, $diff, $calls);
        } catch (MethodNotFoundException $e) {
            $componentInstance = $this->voltComponentFor($snapshot);

            if ($componentInstance instanceof Component) {
                $method = collect($calls)->first(fn (array $call) => str_contains($e->getMessage(), sprintf(
                    'Public method [%s]', $call['method'],
                )), fn () => throw $e)['method'];

                Reflection::setExceptionMessage($e, "Method or action [$method] does not exist on component [{$componentInstance->voltComponentName()}].");
            }

            throw $e;
        } catch (MissingRulesException $e) {
            $componentInstance = $this->voltComponentFor($snapshot);

            if ($componentInstance instanceof Component) {
                Reflection::setExceptionMessage(
                    $e,
                    "Missing [\$rules/rules()] property/method on: [{$componentInstance->voltComponentName()}].",
                );
            }

            throw $e;
        }
    }

    /**
     * Get the Volt component that is handling the given snapshot, if any.
     *
     * Livewire 4 pops the component off its stack before the exception reaches
     * us, so when the stack is empty we rebuild the component from the snapshot.
     */
    protected function voltComponentFor(array $snapshot): ?Component
    {
        $component = $this->current();

        if (! $component instanceof Component && is_string($name = $snapshot['memo']['name'] ?? null)) {
            $component = $this->new($name);
        }

        return $component instanceof Component ? $component : null;
    }
}
