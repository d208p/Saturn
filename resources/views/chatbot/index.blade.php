
@extends('layouts.app')

@section('title', 'Saturn Intelligence')

@section('content')

<div class="saturn-chat">

    <div class="chat-header">
        <div>
            <h2>Saturn AI</h2>
            <p>
                Asistentul tău pentru investiții și platforma Saturn.
                Sold disponibil: €{{ number_format(auth()->user()->balance, 2) }}
            </p>
        </div>
        <div class="ai-status">
            <span></span>
            AI Assistant
        </div>
    </div>

    <div class="chat-card">

        <!-- Messages -->
        <div id="chat-messages" class="chat-messages">

            <div class="chat-message bot-message">
                <div class="message-avatar">S</div>

                <div class="message-content">
                    <div class="message-name">SATURN AI</div>
                    <div class="message-body">
                        Salut, {{ auth()->user()->name }}!

                        Sunt asistentul tău Saturn. Te pot ajuta să înțelegi
                        platforma, să analizezi portofoliul sau să compari
                        oportunitățile de investiții disponibile.

                        Cu ce începem?
                    </div>
                </div>
            </div>

        </div>

        <!-- Quick prompts -->
        <div class="chat-suggestions">

            <button type="button" class="quick-prompt"
                data-prompt="Analizează-mi portofoliul și spune-mi ce observi.">
                Analizează-mi portofoliul
            </button>

            <button type="button" class="quick-prompt"
                data-prompt="Ce investiții sunt disponibile acum pe Saturn?">
                Oportunități disponibile
            </button>

            <button type="button" class="quick-prompt"
                data-prompt="Cum funcționează distribuirea profiturilor?">
                Distribuirea profiturilor
            </button>

            <button type="button" class="quick-prompt"
                data-prompt="Explică-mi Secondary Market.">
                Secondary Market
            </button>

        </div>

        <!-- Input -->
        <form id="chat-form" class="chat-form">

            <input
                type="text"
                id="chat-input"
                placeholder="Întreabă Saturn AI..."
                autocomplete="off"
                maxlength="1000"
                required
            >

            <button type="submit" id="chat-submit">
                Trimite
                <span>➤</span>
            </button>

        </form>

    </div>

    <p class="chat-disclaimer">
        Informațiile oferite de Saturn AI au scop informativ și nu garantează
        rezultate sau randamente ale investițiilor.
    </p>

</div>


<style>
.saturn-chat {
    max-width: 900px;
    margin: 0 auto;
}

.chat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.chat-header h2 {
    margin: 0 0 5px;
}

.chat-header p {
    margin: 0;
    color: var(--muted, #999);
    font-size: 0.88rem;
}

.ai-status {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 0.8rem;
    color: var(--muted, #aaa);
    white-space: nowrap;
}

.ai-status span {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #00c987;
    box-shadow: 0 0 8px rgba(0, 201, 135, 0.5);
}

.chat-card {
    display: flex;
    flex-direction: column;
    height: min(680px, 72vh);
    min-height: 480px;
    overflow: hidden;
    border: 1px solid var(--card-border);
    border-radius: 14px;
    background: var(--card-bg, rgba(255,255,255,0.025));
}

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 22px;
    scroll-behavior: smooth;
}

.chat-message {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    max-width: 92%;
}

.bot-message {
    align-self: flex-start;
}

.user-message {
    align-self: flex-end;
    flex-direction: row-reverse;
}

.message-avatar {
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: rgba(255, 215, 0, 0.14);
    border: 1px solid rgba(255, 215, 0, 0.3);
    color: #ffd700;
    font-weight: 800;
    font-size: 0.9rem;
}

.user-message .message-avatar {
    background: rgba(255,255,255,0.08);
    border-color: var(--card-border);
    color: white;
}

.message-content {
    min-width: 0;
    max-width: 100%;
}

.message-name {
    margin-bottom: 7px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.8px;
    color: #d6b84f;
}

.user-message .message-name {
    text-align: right;
    color: var(--muted, #aaa);
}

.message-body {
    padding: 13px 16px;
    border-radius: 3px 13px 13px 13px;
    border: 1px solid var(--card-border);
    background: rgba(255,255,255,0.045);
    line-height: 1.65;
    font-size: 0.93rem;
    overflow-wrap: anywhere;
}

.user-message .message-body {
    border-radius: 13px 3px 13px 13px;
    border-color: rgba(255,215,0,0.23);
    background: rgba(255,215,0,0.09);
    white-space: pre-wrap;
}

/* Markdown formatting */

.markdown-body > :first-child {
    margin-top: 0;
}

.markdown-body > :last-child {
    margin-bottom: 0;
}

.markdown-body p {
    margin: 9px 0;
}

.markdown-body h1,
.markdown-body h2,
.markdown-body h3,
.markdown-body h4 {
    line-height: 1.35;
    margin: 19px 0 9px;
    color: #f1d36d;
}

.markdown-body h1 {
    font-size: 1.2rem;
}

.markdown-body h2 {
    font-size: 1.08rem;
}

.markdown-body h3,
.markdown-body h4 {
    font-size: 0.98rem;
}

.markdown-body strong {
    color: #f3d46f;
    font-weight: 750;
}

.markdown-body ul,
.markdown-body ol {
    padding-left: 22px;
    margin: 10px 0;
}

.markdown-body li {
    margin: 5px 0;
    padding-left: 3px;
}

.markdown-body blockquote {
    margin: 13px 0;
    padding: 10px 14px;
    border-left: 3px solid #c5a747;
    background: rgba(255,215,0,0.055);
    color: var(--muted, #bbb);
    border-radius: 0 7px 7px 0;
}

.markdown-body hr {
    border: 0;
    border-top: 1px solid var(--card-border);
    margin: 16px 0;
}

.markdown-body a {
    color: #e8c95e;
    text-decoration: underline;
}

.markdown-body code {
    padding: 2px 5px;
    border-radius: 4px;
    background: rgba(255,255,255,0.09);
    font-size: 0.88em;
}

.markdown-body pre {
    overflow-x: auto;
    padding: 13px;
    border-radius: 8px;
    background: rgba(0,0,0,0.3);
}

.markdown-body pre code {
    padding: 0;
    background: transparent;
}

.markdown-body table {
    display: block;
    width: 100%;
    overflow-x: auto;
    border-collapse: collapse;
    margin: 13px 0;
    font-size: 0.85rem;
}

.markdown-body th,
.markdown-body td {
    padding: 9px 12px;
    border: 1px solid var(--card-border);
    text-align: left;
    white-space: normal;
}

.markdown-body th {
    color: #f1d36d;
    background: rgba(255,215,0,0.07);
}

.markdown-body img {
    max-width: 100%;
    height: auto;
}

/* Suggestions */

.chat-suggestions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 13px 18px;
    border-top: 1px solid var(--card-border);
}

.quick-prompt {
    padding: 7px 12px;
    border: 1px solid var(--card-border);
    border-radius: 30px;
    background: rgba(255,255,255,0.035);
    color: inherit;
    font-size: 0.78rem;
    cursor: pointer;
    transition: 0.2s;
}

.quick-prompt:hover {
    border-color: rgba(255,215,0,0.5);
    background: rgba(255,215,0,0.08);
    color: #f1d36d;
}

.quick-prompt:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Input */

.chat-form {
    display: flex;
    gap: 10px;
    padding: 15px 18px;
    border-top: 1px solid var(--card-border);
    background: rgba(0,0,0,0.12);
}

.chat-form input {
    flex: 1;
    min-width: 0;
    padding: 12px 14px;
    border: 1px solid var(--card-border);
    border-radius: 8px;
    background: rgba(255,255,255,0.045);
    color: inherit;
    outline: none;
}

.chat-form input:focus {
    border-color: rgba(255,215,0,0.55);
}

.chat-form button {
    padding: 10px 17px;
    border: none;
    border-radius: 8px;
    background: #d6b84f;
    color: #171717;
    font-weight: 750;
    cursor: pointer;
}

.chat-form button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.chat-disclaimer {
    margin: 12px 0;
    text-align: center;
    font-size: 0.76rem;
    color: var(--muted, #888);
}

@media (max-width: 600px) {
    .chat-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .chat-card {
        height: 70vh;
        min-height: 450px;
    }

    .chat-messages {
        padding: 15px;
    }

    .chat-message {
        max-width: 100%;
    }

    .chat-suggestions {
        gap: 6px;
        padding: 10px;
    }

    .quick-prompt {
        font-size: 0.72rem;
    }

    .chat-form {
        padding: 11px;
    }

    .chat-form button {
        padding: 9px 12px;
    }
}
</style>


<!-- Markdown parser -->
<script src="https://cdn.jsdelivr.net/npm/marked@18.2.0/lib/marked.umd.js"></script>

<!-- HTML sanitizer -->
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.4.18/dist/purify.min.js"></script>


<script>
document.addEventListener('DOMContentLoaded', () => {

    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const chatSubmit = document.getElementById('chat-submit');
    const quickPrompts = document.querySelectorAll('.quick-prompt');

    const askUrl = @json(route('chatbot.ask'));
    const csrfToken = @json(csrf_token());

    const history = [];
    let isSending = false;

    /**
     * Render Markdown safely.
     * User messages are always displayed as plain text.
     */
    function renderMarkdown(text) {
        if (!window.marked || !window.DOMPurify) {
            return null;
        }

        const html = window.marked.parse(text, {
            gfm: true,
            breaks: true
        });

        return window.DOMPurify.sanitize(html, {
            USE_PROFILES: {
                html: true
            }
        });
    }

    /**
     * Append a message to the conversation.
     */
    function appendMessage(role, text) {

        const isUser = role === 'user';

        const wrapper = document.createElement('div');
        wrapper.className = `chat-message ${isUser ? 'user-message' : 'bot-message'}`;

        const avatar = document.createElement('div');
        avatar.className = 'message-avatar';
        avatar.textContent = isUser ? 'U' : 'S';

        const content = document.createElement('div');
        content.className = 'message-content';

        const label = document.createElement('div');
        label.className = 'message-name';
        label.textContent = isUser ? 'TU' : 'SATURN AI';

        const body = document.createElement('div');
        body.className = 'message-body';

        if (isUser) {
            body.textContent = text;
        } else {
            body.classList.add('markdown-body');

            const safeHtml = renderMarkdown(text);

            if (safeHtml !== null) {
                body.innerHTML = safeHtml;
            } else {
                body.textContent = text;
            }
        }

        content.appendChild(label);
        content.appendChild(body);

        wrapper.appendChild(avatar);
        wrapper.appendChild(content);

        chatMessages.appendChild(wrapper);

        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    /**
     * Toggle input state while waiting for Groq.
     */
    function setLoading(loading) {

        isSending = loading;

        chatInput.disabled = loading;
        chatSubmit.disabled = loading;

        quickPrompts.forEach(button => {
            button.disabled = loading;
        });

        chatSubmit.innerHTML = loading
            ? 'Se gândește...'
            : 'Trimite <span>➤</span>';
    }

    /**
     * Send a message to Saturn AI.
     */
    async function sendPrompt(messageText) {

        const message = messageText.trim();

        if (!message || isSending) {
            return;
        }

        appendMessage('user', message);

        chatInput.value = '';

        setLoading(true);

        try {

            const response = await fetch(askUrl, {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },

                body: JSON.stringify({
                    message: message,
                    history: history.slice(-8)
                })
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {

                appendMessage(
                    'assistant',
                    data.message || 'A apărut o eroare. Încearcă din nou.'
                );

                return;
            }

            if (typeof data.reply !== 'string' || !data.reply.trim()) {

                appendMessage(
                    'assistant',
                    'Nu am putut genera un răspuns. Încearcă din nou.'
                );

                return;
            }

            appendMessage('assistant', data.reply);

            history.push({
                role: 'user',
                content: message
            });

            history.push({
                role: 'assistant',
                content: data.reply
            });

        } catch (error) {

            appendMessage(
                'assistant',
                'A apărut o eroare de conexiune. Verifică internetul și încearcă din nou.'
            );

            console.error('Saturn AI request failed:', error);

        } finally {

            setLoading(false);
            chatInput.focus();

        }
    }

    chatForm.addEventListener('submit', event => {

        event.preventDefault();

        sendPrompt(chatInput.value);

    });

    quickPrompts.forEach(button => {

        button.addEventListener('click', () => {

            sendPrompt(button.dataset.prompt || button.textContent);

        });

    });

});
</script>

@endsection
