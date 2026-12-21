<?php

namespace Jovian\UIToolkits\Raven\Windowing;

use Voyager\Contracts\Core\FrameworkCore;
use Voyager\Contracts\IOPools\LoopResource;
use Surface\Contracts\Toolkits\ToolkitWindowFactory;
use Surface\Windowing\WindowingLibraryConnectionBridge;
use Jovian\UIToolkits\Raven\Actions\macOS\RemoveDockIcon;

class RavenWindowBridge extends WindowingLibraryConnectionBridge implements ToolkitWindowFactory
{
    protected array $raven_config;

    public function __construct(
        FrameworkCore $app
    )
    {
        $this->raven_config = $app->get('config')['ui-toolkits.libraries.raven'] ?? [
            'r_init' => ['backend' => 'default'],
        ];
        parent::__construct($app);
    }

    public function bringOnline(): bool
    {
        $results = false;

        if($this->occupied())
        {
            $results = true;
        }
        else
        {
            $backend = $this->raven_config['r_init']['backend'];
            $results = $this->occupy($this->api->init($backend));

            if(!$results)
            {
                $this->logFailure('Raven did not come online.', ['backend' => $backend, 'reason' => $this->api->lastError()]);
            }
        }

        return $results;
    }

    public function takeOffline(): bool
    {
        $results = false;

        if($this->windowsProvisioned())
        {
            $this->logFailure('Raven did not go offline: it still has a window open.');
        }
        elseif($this->shutdown())
        {
            $this->occupy(false);
            $results = true;
            RemoveDockIcon::run();
        }
        else
        {
            $this->logFailure('Raven did not go offline.', ['reason' => $this->api->lastError()]);
        }

        return $results;
    }

    public function getEngine(): string
    {
        return 'raven';
    }

    protected function factoryWindow(string $name): RavenWindow
    {
        return new RavenWindow($name, $this);
    }

    /**
     * A sleeper when the loop gives its descriptor and this PHP can run a second thread to watch it for
     * Raven; otherwise the polled resource every library can have.
     */
    protected function makeResource(?int $descriptor): LoopResource
    {
        return $this->threadWokenResource($descriptor, 'Raven', static function(): void {
            Rwake_up();
        });
    }

    /**
     * Ends the thread that wakes Raven before Raven itself is stopped, so it does not call into Raven as it goes.
     */
    protected function shutdown(): bool
    {
        $this->releaseSleeper();

        return $this->api->shutdown();
    }

    protected function commitLibrary(float $wait): void
    {
        $this->api->processEvents($wait);
    }

    protected function wireAPILibrary(): void
    {
        $this->api = new RavenWindowingAPI();
    }
}
