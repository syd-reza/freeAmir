<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

class ShowMessageBags extends Component
{
    /**
     * Flash bags handed to the swipe-toast layer.
     *
     * @var array<int, array{type: string, messages: array<int, string>}>
     */
    public array $toastPayload = [];

    public function __construct(
        public string $type = 'errors'
    ) {}

    public function render()
    {
        $types = ['success' => 'success', 'warning' => 'warning', 'errors' => 'error', 'error' => 'error', 'info' => 'info'];

        foreach ($types as $sessionType => $toastType) {
            $messages = Session::pull($sessionType);

            if ($messages instanceof ViewErrorBag) {
                $messages = collect($messages->getMessages())->flatten()->all();
            }

            if (is_string($messages)) {
                $messages = [$messages];
            }

            $messages = collect(is_array($messages) ? $messages : [])
                ->flatten()
                ->filter(fn ($message) => is_string($message) && trim($message) !== '')
                ->values()
                ->all();

            if ($messages === []) {
                continue;
            }

            $this->toastPayload[] = [
                'type' => $toastType,
                'messages' => $messages,
            ];
        }

        return view('components.show-message-bags');
    }
}
