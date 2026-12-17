<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue';
import axios from 'axios';

const props = defineProps({
    thread: {
        type: Object,
        required: true
    },
    auth: {
        type: Object,
        required: true
    }
});

const messages = ref([]);
const newMessage = ref('');
const isSubmitting = ref(false);
const chatContainer = ref(null);
const isLoading = ref(false);

const fetchMessages = async (silent = false) => {
    if (!silent) isLoading.value = true;
    try {
        const res = await axios.get(`/api/run-connect/threads/${props.thread.id}/messages`);
        messages.value = res.data.messages;
        if (!silent) {
            nextTick(() => {
                scrollToBottom();
            });
        }
    } catch (err) {
        console.error('Error fetching chat:', err);
    } finally {
        if (!silent) isLoading.value = false;
    }
};

const handleIncomingMessage = (e) => {
    // Only add if not already present (prevent duplicates from self-sent)
    if (!messages.value.find(m => m.id === e.message.id)) {
        messages.value.push(e.message);
        nextTick(() => {
            scrollToBottom();
        });
    }
};

const sendMessage = async () => {
    if (!newMessage.value.trim() || isSubmitting.value) return;
    
    isSubmitting.value = true;
    try {
        const res = await axios.post(`/api/run-connect/threads/${props.thread.id}/messages`, {
            message: newMessage.value
        });
        messages.value.push(res.data.data);
        newMessage.value = '';
        scrollToBottom();
    } catch (err) {
        console.error('Error sending message:', err);
        alert('Gagal mengirim pesan.');
    } finally {
        isSubmitting.value = false;
    }
};

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const formatTime = (isoString) => {
    const d = new Date(isoString);
    return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
};

onMounted(() => {
    fetchMessages();
    
    // Use Laravel Echo for real-time WebSocket chat
    if (window.Echo) {
        window.Echo.private(`thread.${props.thread.id}`)
            .listen('.RunThreadMessageSent', (e) => {
                handleIncomingMessage(e);
            });
    }
});

onUnmounted(() => {
    if (window.Echo) {
        window.Echo.leave(`thread.${props.thread.id}`);
    }
});
</script>

<template>
    <div class="flex flex-col h-[55vh] bg-rl-bg border border-rl-border rounded-lg overflow-hidden">
        <!-- Chat Area -->
        <div ref="chatContainer" class="flex-1 overflow-y-auto p-4 space-y-3.5">
            <div v-if="messages.length === 0" class="text-center text-rl-muted py-10 text-xs">
                Belum ada pesan. Mulai obrolan dengan teman lari Anda!
            </div>

            <div
                v-for="msg in messages"
                :key="msg.id"
                class="flex gap-2.5"
                :class="msg.user_id === auth.user.id ? 'flex-row-reverse' : 'flex-row'"
            >
                <!-- Avatar -->
                <img
                    :src="msg.user.avatar || '/images/default-avatar.svg'"
                    :alt="msg.user.name"
                    class="w-8 h-8 rounded-full object-cover border border-rl-border shrink-0"
                />

                <!-- Bubble -->
                <div class="flex flex-col max-w-[75%]" :class="msg.user_id === auth.user.id ? 'items-end' : 'items-start'">
                    <span class="text-xs font-mono text-rl-muted mb-1 px-1">
                        {{ msg.user.name }} &bull; {{ formatTime(msg.created_at) }}
                    </span>
                    <div
                        class="px-3.5 py-2 rounded-lg text-sm break-words"
                        :class="msg.user_id === auth.user.id
                            ? 'bg-rl-accent text-rl-accent-fg font-medium'
                            : 'bg-rl-surface text-rl-text border border-rl-border'"
                    >
                        {{ msg.message }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Input Area -->
        <div class="p-3 bg-rl-surface border-t border-rl-border">
            <form @submit.prevent="sendMessage" class="flex items-center gap-2">
                <input
                    v-model="newMessage"
                    type="text"
                    placeholder="Ketik pesan..."
                    class="flex-1 bg-rl-surface-2 border border-rl-border rounded-md px-3.5 py-2 text-sm text-rl-text placeholder-rl-muted outline-none focus:border-rl-accent"
                    :disabled="isSubmitting"
                />
                <button
                    type="submit"
                    :disabled="isSubmitting || !newMessage.trim()"
                    class="px-4 py-2 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-xs rounded-md disabled:opacity-50 transition-colors cursor-pointer shrink-0"
                >
                    Kirim
                </button>
            </form>
        </div>
    </div>
</template>
