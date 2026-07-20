<div class="fixed bottom-6 right-6 z-50">
    <!-- Chat Toggle Button -->
    <button 
        wire:click="toggleChat"
        class="bg-blue-600 hover:bg-blue-700 text-white rounded-full p-4 shadow-lg transition-all duration-300 transform hover:scale-105"
        aria-label="Toggle chat"
    >
        @if($isOpen)
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        @else
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
            </svg>
        @endif
    </button>

    <!-- Chat Window -->
    @if($isOpen)
        <div class="absolute bottom-16 right-0 w-96 h-[500px] bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold">Travel Assistant</h3>
                            <p class="text-xs text-blue-100">
                                @if($isHandedOff)
                                    <span class="flex items-center">
                                        <span class="w-2 h-2 bg-green-400 rounded-full mr-1"></span>
                                        Connected to Agent
                                    </span>
                                @else
                                    <span class="flex items-center">
                                        <span class="w-2 h-2 bg-green-400 rounded-full mr-1"></span>
                                        Online
                                    </span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button wire:click="closeChat" class="text-white/80 hover:text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Rate Limit Warning -->
                @if($remainingMessages < 10)
                    <div class="mt-2 bg-yellow-500/20 rounded-lg p-2 text-xs">
                        <span class="font-semibold">{{ $remainingMessages }}</span> messages remaining this hour
                        @if($rateLimitReset)
                            <span class="text-blue-100">Resets in {{ $rateLimitReset->diffForHumans() }}</span>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Messages Area -->
            <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50" id="chat-messages">
                @foreach($messages as $message)
                    <div class="flex {{ $message['sender'] === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[80%] {{ $message['sender'] === 'user' ? 'bg-blue-600 text-white' : 'bg-white text-gray-800' }} rounded-2xl px-4 py-3 shadow-sm">
                            @if($message['sender'] === 'ai')
                                <div class="flex items-center space-x-2 mb-1">
                                    <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <span class="text-xs text-gray-500">AI Assistant</span>
                                </div>
                            @elseif($message['sender'] === 'human_agent')
                                <div class="flex items-center space-x-2 mb-1">
                                    <div class="w-6 h-6 bg-green-100 rounded-full flex items-center justify-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    <span class="text-xs text-gray-500">Support Agent</span>
                                </div>
                            @endif

                            <div class="prose prose-sm {{ $message['sender'] === 'user' ? 'prose-invert' : '' }}">
                                {!! nl2br(e($message['message'])) !!}
                            </div>

                            <div class="text-xs {{ $message['sender'] === 'user' ? 'text-blue-200' : 'text-gray-400' }} mt-1 flex items-center space-x-1">
                                <span>{{ $message['created_at'] }}</span>
                                @if($message['is_read'] && $message['sender'] === 'user')
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                <!-- Typing Indicator -->
                @if($isTyping)
                    <div class="flex justify-start">
                        <div class="bg-white rounded-2xl px-4 py-3 shadow-sm">
                            <div class="flex space-x-1">
                                <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce"></div>
                                <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0.1s"></div>
                                <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Handoff Option -->
            @if($showHandoffOption)
                <div class="p-3 bg-yellow-50 border-t border-yellow-200">
                    <p class="text-sm text-yellow-800 mb-2">Would you like to speak with a human agent?</p>
                    <div class="flex space-x-2">
                        <button 
                            wire:click="requestHumanHandoff"
                            class="flex-1 bg-yellow-600 hover:bg-yellow-700 text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                        >
                            Yes, Connect Me
                        </button>
                        <button 
                            wire:click="$set('showHandoffOption', false)"
                            class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                        >
                            Continue with AI
                        </button>
                    </div>
                </div>
            @endif

            <!-- Input Area -->
            @if(!$isHandedOff)
                <div class="p-4 border-t bg-white">
                    @if(isset($errors['rate_limit']))
                        <div class="mb-2 bg-red-50 border border-red-200 rounded-lg p-2 text-sm text-red-600">
                            {{ $errors['rate_limit'] }}
                        </div>
                    @endif

                    <form wire:submit="sendMessage" class="flex space-x-2">
                        <input 
                            type="text" 
                            wire:model="message"
                            placeholder="Type your message..."
                            class="flex-1 border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            disabled="{{ $remainingMessages <= 0 ? 'true' : 'false' }}"
                        />
                        <button 
                            type="submit"
                            class="bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white px-4 py-2 rounded-lg transition-colors"
                            disabled="{{ $message === '' || $remainingMessages <= 0 ? 'true' : 'false' }}"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                        </button>
                    </form>
                </div>
            @else
                <div class="p-4 border-t bg-gray-50 text-center text-sm text-gray-600">
                    You're connected with a human agent. They will respond shortly.
                </div>
            @endif
        </div>
    @endif

    <!-- Script for auto-scroll -->
    <script>
        document.addEventListener('livewire:update', () => {
            const chatMessages = document.getElementById('chat-messages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        });
    </script>
</div>
