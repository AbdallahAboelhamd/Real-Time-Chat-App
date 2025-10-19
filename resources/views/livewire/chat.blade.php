<div class="flex h-screen bg-gray-900 text-white">

    <!-- Sidebar -->
    <div class="w-1/4 border-r border-gray-700 p-4 flex flex-col">
        <h2 class="text-xl font-bold mb-4">Users</h2>

        <ul class="space-y-2 overflow-y-auto flex-1 pr-2">
            @foreach ($users as $user)
                <li wire:click="selectUser({{ $user->id }})"
                    class="p-2 rounded-lg bg-gray-800 hover:bg-gray-700 cursor-pointer {{ $selectedUser && $selectedUser->id === $user->id ? 'bg-gray-700' : '' }}">
                    <span class="font-semibold">{{ $user->name }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <!-- Chat Area -->

    <div class="flex-1 flex flex-col">
        @if ($selectedUser)
            <!-- Header -->
       <div class="flex justify-center mt-4">
    <button wire:click="clearChat"
        class="bg-red-500 hover:bg-red-600 text-white text-sm px-3 py-1 rounded transition-colors duration-200" style="border-radius: 50px">
        Clear chat
    </button>
</div>


            <div class="flex items-center justify-between p-4 border-b border-gray-700">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-gray-700"></div>
                    <div>
                        <h3 class="font-semibold">{{ $selectedUser->name }}</h3>
                        <p class="text-sm text-gray-400">Online</p>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div class="flex-1 overflow-y-auto p-4 space-y-3">
                @foreach ($messages as $msg)
                    <div class="flex {{ $msg->sender_id == Auth::id() ? 'justify-end' : 'justify-start' }}">
                        <div
                            class="{{ $msg->sender_id == Auth::id() ? 'bg-blue-600' : 'bg-gray-800' }} rounded-2xl p-3 max-w-xs">
                            {{ $msg->message }}
                        </div>
                    </div>
                @endforeach
            </div>

            <div id="typing-indicator" class="px-4 pb-1 text-xs text-gray-400 italic"></div>
            <!-- Message Input -->
            <form wire:submit.prevent="sendMessage" class="p-4 border-t border-gray-700 flex space-x-3">
                <input type="text" wire:model.defer.live="newMessage" placeholder="Type a message..."
                    class="flex-1 p-2 rounded-lg bg-gray-800 border border-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-600">
                <button class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg font-semibold transition">
                    Send
                </button>
            </form>
        @else
            <div class="flex flex-1 items-center justify-center text-gray-500">
                Select a user to start chatting
            </div>
        @endif
    </div>
</div>
<script>
    document.addEventListener('livewire:load', () => {
        // استمع لحدث userTyping من Livewire
        Livewire.on('userTyping', event => {
            // إرسال whisper للشخص الآخر
            window.Echo.private(`chat.${event.selectedUserID}`)
                .whisper('typing', {
                    userID: event.userID,
                    userName: event.userName,
                    isTyping: true
                });
        });

        // استقبال whisper من الشخص الآخر
        window.Echo.private(`chat.{{ $loginID }}`)
            .listenForWhisper('typing', event => {
                const t = document.getElementById("typing-indicator");

                if (event.isTyping) {
                    t.innerText = `${event.userName} is typing...`;

                    // اختفاء typing بعد 2 ثانية اذا توقف عن الكتابة
                    clearTimeout(window.typingTimeout);
                    window.typingTimeout = setTimeout(() => {
                        t.innerText = '';
                    }, 2000);
                } else {
                    t.innerText = '';
                }
            });
    });
</script>
