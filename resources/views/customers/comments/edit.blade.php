<x-app-layout :title="__('Edit Comment')">
    <div id="customers-comments-edit-1" class="card bg-base-100 shadow-xl">
        <form action="{{ route('comments.update', [$comment->customer_id, $comment]) }}" method="POST">
            @csrf
            @method('PUT')
            <div id="customers-comments-edit-2" class="card-body">
                <div id="customers-comments-edit-3" class="card-title">{{ __('Edit comment') }}</div>
                <x-show-message-bags />

                @include('customers.comments.form')
                <div id="customers-comments-edit-4" class="card-actions justify-end">
                    <a href="{{ route('comments.index', $comment->customer) }}" class="btn">{{ __('cancel') }}</a>
                    <button class="btn btn-primary"> {{ __('Edit') }} </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
