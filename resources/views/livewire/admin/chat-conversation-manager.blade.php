<div class="space-y-6">
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm text-gray-500">Total Conversations</div>
            <div class="text-2xl font-bold text-gray-900">{{ $this->getStats()['total'] }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm text-gray-500">Active</div>
            <div class="text-2xl font-bold text-blue-600">{{ $this->getStats()['active'] }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm text-gray-500">Handed Off</div>
            <div class="text-2xl font-bold text-yellow-600">{{ $this->getStats()['handed_off'] }}</div>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-sm text-gray-500">Closed</div>
            <div class="text-2xl font-bold text-gray-600">{{ $this->getStats()['closed'] }}</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-wrap gap-4">
            <div class="flex-1 min-w-[200px]">
                <input 
                    type="text" 
                    wire:model="search"
                    placeholder="Search by user, email, or session ID..."
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>
            <div>
                <select wire:model="statusFilter" class="border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="handed_off">Handed Off</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            <div>
                <select wire:model="languageFilter" class="border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all">All Languages</option>
                    <option value="en">English</option>
                    <option value="si">Sinhala</option>
                    <option value="ta">Tamil</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Conversations List -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Conversation List -->
        <div class="lg:col-span-1 bg-white rounded-lg shadow">
            <div class="p-4 border-b">
                <h3 class="font-semibold text-gray-900">Conversations</h3>
            </div>
            <div class="divide-y max-h-[600px] overflow-y-auto">
                @foreach($conversations as $conversation)
                    <div 
                        wire:click="selectConversation({{ $conversation->id }})"
                        class="p-4 hover:bg-gray-50 cursor-pointer {{ $selectedConversation === $conversation->id ? 'bg-blue-50 border-l-4 border-blue-500' : '' }}"
                    >
                        <div class="flex items-center justify-between mb-2">
                            <div class="font-medium text-gray-900">
                                {{ $conversation->user ? $conversation->user->name : 'Guest' }}
                            </div>
                            <span class="text-xs px-2 py-1 rounded-full 
                                {{ $conversation->status === 'active' ? 'bg-green-100 text-green-800' : 
                                   ($conversation->status === 'handed_off' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                {{ ucfirst(str_replace('_', ' ', $conversation->status)) }}
                            </span>
                        </div>
                        <div class="text-sm text-gray-500">
                            {{ $conversation->user ? $conversation->user->email : $conversation->session_id }}
                        </div>
                        <div class="flex items-center justify-between mt-2 text-xs text-gray-400">
                            <span>{{ strtoupper($conversation->language) }}</span>
                            <span>{{ $conversation->last_activity_at ? $conversation->last_activity_at->diffForHumans() : 'Never' }}</span>
                        </div>
                        @if($conversation->handed_off_to)
                            <div class="text-xs text-gray-500 mt-1">
                                Agent: {{ $conversation->handedOffTo->name }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            {{ $conversations->links() }}
        </div>

        <!-- Conversation Details -->
        <div class="lg:col-span-2 bg-white rounded-lg shadow">
            @if($selectedConversation)
                <div class="flex flex-col h-[600px]">
                    <!-- Header -->
                    <div class="p-4 border-b flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">Conversation #{{ $selectedConversation }}</h3>
                            <div class="text-sm text-gray-500">
                                {{ $conversationMessages[0]['created_at'] ?? 'No messages' }}
                            </div>
                        </div>
                        <div class="flex space-x-2">
                            @if($conversation->status === 'active')
                                <button 
                                    wire:click="takeOverConversation({{ $selectedConversation }})"
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm"
                                >
                                    Take Over
                                </button>
                            @endif
                            <button 
                                wire:click="closeConversation({{ $selectedConversation }})"
                                class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1 rounded text-sm"
                            >
                                Close
                            </button>
                            <button 
                                wire:click="deleteConversation({{ $selectedConversation }})"
                                class="bg-red-100 hover:bg-red-200 text-red-700 px-3 py-1 rounded text-sm"
                            >
                                Delete
                            </button>
                        </div>
                    </div>

                    <!-- Messages -->
                    <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50">
                        @foreach($conversationMessages as $message)
                            <div class="flex {{ $message['sender'] === 'user' ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[80%] rounded-2xl px-4 py-3 shadow-sm
                                    {{ $message['sender'] === 'user' ? 'bg-blue-600 text-white' : 
                                       ($message['sender'] === 'ai' ? 'bg-purple-100 text-gray-800' : 'bg-green-100 text-gray-800') }}">
                                    <div class="text-xs mb-1 opacity-75">
                                        {{ $message['sender'] === 'user' ? 'User' : 
                                           ($message['sender'] === 'ai' ? 'AI Assistant' : 'Support Agent') }}
                                    </div>
                                    <div>{{ $message['message'] }}</div>
                                    <div class="text-xs mt-1 opacity-75">{{ $message['created_at'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Admin Input -->
                    <div class="p-4 border-t">
                        <form wire:submit="sendAdminMessage" class="flex space-x-2">
                            <input 
                                type="text" 
                                wire:model="adminMessage"
                                placeholder="Type your response as a support agent..."
                                class="flex-1 border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <button 
                                type="submit"
                                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"
                            >
                                Send
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="flex items-center justify-center h-[600px] text-gray-500">
                    <div class="text-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto mb-4 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        <p>Select a conversation to view details</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
