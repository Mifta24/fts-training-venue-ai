import { aiState } from './ai-state';
import { formatMoney } from './money';
import { canSpeakLocale, speak as sayAloud, stop as stopVoice, unlock as unlockVoice } from './voice';
import { interpret as interpretNav, decisiveAction, earlyDelay, perform as performNav } from './voice-nav';
/**
 * AI Coordinator chat panel. Vanilla JS, no framework: sends guest messages to
 * the Laravel backend and renders both plain text and the structured
 * ui_payload the AI's tools attach (room cards, price quotes, booking
 * confirmations, handover notices) as real DOM, not markdown-in-a-bubble.
 */
function initCoordinator() {
    const root = document.getElementById('coordinator-app');
    const widget = document.querySelector('[data-chat-widget]');
    if (!root || !widget) return;

    const config = {
        startUrl: root.dataset.startUrl,
        messageUrl: root.dataset.messageUrl,
        historyUrl: root.dataset.historyUrl,
        storageKey: root.dataset.storageKey,
        locale: root.dataset.locale,
        currency: root.dataset.currency,
        lobbyUrl: root.dataset.lobbyUrl,
        roomUrlTemplate: root.dataset.roomUrl,
        teamUrl: root.dataset.teamUrl,
        reservationUrlTemplate: root.dataset.reservationUrl,
        labels: {
            placeholder: root.dataset.labelPlaceholder,
            send: root.dataset.labelSend,
            mic: root.dataset.labelMic,
            micListening: root.dataset.labelMicListening,
            micDenied: root.dataset.labelMicDenied,
            micNoSpeech: root.dataset.labelMicNospeech,
            voice: root.dataset.labelVoice,
            voiceOn: root.dataset.labelVoiceOn,
            call: root.dataset.labelCall,
            callOn: root.dataset.labelCallOn,
            callEnded: root.dataset.labelCallEnded,
            talkHint: root.dataset.labelTalkHint,
            open: root.dataset.labelOpen,
            close: root.dataset.labelClose,
            intro: root.dataset.labelIntro,
            cateringIncluded: root.dataset.labelCateringIncluded,
            maxParticipants: root.dataset.labelMaxParticipants,
            noCatering: root.dataset.labelNoCatering,
            day: root.dataset.labelDay,
            discount: root.dataset.labelDiscount,
            noAvailability: root.dataset.labelNoAvailability,
            bookingReceived: root.dataset.labelBookingReceived,
            reference: root.dataset.labelReference,
            thinking: root.dataset.labelThinking,
            handedOver: root.dataset.labelHandedOver,
            statusSent: root.dataset.labelStatusSent,
            statusWaiting: root.dataset.labelStatusWaiting,
            statusReplied: root.dataset.labelStatusReplied,
            draftTitle: root.dataset.labelDraftTitle,
            draftBody: root.dataset.labelDraftBody,
            draftKeep: root.dataset.labelDraftKeep,
            draftDiscard: root.dataset.labelDraftDiscard,
            viewDetails: root.dataset.labelViewDetails,
            roomDetailsQuestion: root.dataset.labelRoomDetailsQuestion,
            bookNow: root.dataset.labelBookNow,
            menuHeading: root.dataset.labelMenuHeading,
            team: root.dataset.labelTeam,
            error: root.dataset.labelError,
            slow: root.dataset.labelSlow,
            retry: root.dataset.labelRetry,
        },
    };

    const messagesEl = root.querySelector('[data-messages]');
    const formEl = root.querySelector('[data-chat-form]');
    const inputEl = root.querySelector('[data-chat-input]');
    const submitEl = root.querySelector('[data-chat-submit]');
    const speechLocales = { id: 'id-ID', en: 'en-US', ja: 'ja-JP', th: 'th-TH', zh: 'zh-TW' };
    const micEl = root.querySelector('[data-chat-mic]');
    const voiceEl = root.querySelector('[data-chat-voice]');
    const callEl = root.querySelector('[data-chat-call]');
    const statusBanner = root.querySelector('[data-status-banner]');
    const chatStatus = root.querySelector('[data-chat-status]');
    const thinkingIndicator = root.querySelector('[data-thinking-indicator]');
    const draftDialog = root.querySelector('[data-draft-dialog]');
    const draftKeep = root.querySelector('[data-draft-keep]');
    const draftDiscard = root.querySelector('[data-draft-discard]');
    const chatLog = root.querySelector('#coordinator-chat-log');
    const closeButton = widget.querySelector('[data-chat-close]');
    const launcher = widget.querySelector('[data-chat-launcher]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    let ready = false;
    let busy = false;
    let handedOver = false;
    let knownMessageCount = 0;
    let pollTimer = null;
    let isOpen = false;
    let draftDialogOpen = false;

    function setChatStatus(text, tone = '') {
        if (!chatStatus) return;

        chatStatus.textContent = text || '';
        chatStatus.className = `chat-status${text ? ` is-${tone}` : ''}`;
        chatStatus.hidden = !text;
    }

    function showDraftDialog() {
        if (!draftDialog) return;

        draftDialogOpen = true;
        draftDialog.hidden = false;
        draftDialog.setAttribute('aria-hidden', 'false');
        requestAnimationFrame(() => draftKeep?.focus());
    }

    function hideDraftDialog({ focusInput = false } = {}) {
        if (!draftDialog) return;

        draftDialogOpen = false;
        draftDialog.hidden = true;
        draftDialog.setAttribute('aria-hidden', 'true');
        if (focusInput) inputEl.focus();
    }

    function syncPanelState() {
        root.classList.toggle('is-open', isOpen);
        root.dataset.chatState = isOpen ? 'open' : 'closed';
        chatLog?.setAttribute('aria-hidden', String(!isOpen));
        formEl?.setAttribute('aria-hidden', String(!isOpen));
        launcher?.setAttribute('aria-expanded', String(isOpen));
    }

    function openPanel({ focus = false } = {}) {
        isOpen = true;
        syncPanelState();
        scrollToBottom();

        if (focus) {
            requestAnimationFrame(() => inputEl.focus());
        }
    }

    function finishClosePanel({ restoreFocus = true } = {}) {
        isOpen = false;
        endCall();
        stopListening({ discard: true });
        stopReading();
        syncPanelState();
        hideDraftDialog();
        if (restoreFocus) launcher?.focus();
    }

    function closePanel({ confirmDraft = true, restoreFocus = true } = {}) {
        if (confirmDraft && inputEl?.value.trim()) {
            showDraftDialog();
            return;
        }

        finishClosePanel({ restoreFocus });
    }

    closeButton?.addEventListener('click', () => closePanel());
    launcher?.addEventListener('click', () => openPanel({ focus: true }));
    draftKeep?.addEventListener('click', () => hideDraftDialog({ focusInput: true }));
    draftDiscard?.addEventListener('click', () => {
        inputEl.value = '';
        finishClosePanel();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        if (draftDialogOpen) {
            hideDraftDialog({ focusInput: true });
            return;
        }

        if (isOpen) closePanel();
    });
    syncPanelState();

    // Amounts from the server are already in the page language's currency.
    function money(value) {
        return formatMoney(value, config.currency);
    }

    // Cloudflare drops a request that is still unanswered after 100s, so give
    // up just before that and let the guest retry instead of waiting forever.
    const API_TIMEOUT_MS = 95000;

    async function api(url, body) {
        let response;

        try {
            response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify(body || {}),
                signal: AbortSignal.timeout(API_TIMEOUT_MS),
            });
        } catch (err) {
            const error = new Error(err.name === 'TimeoutError' ? 'Request timed out' : 'Network error');
            error.status = err.name === 'TimeoutError' ? 408 : 0;
            throw error;
        }

        if (!response.ok) {
            const payload = await response.json().catch(() => ({}));
            const error = new Error(payload.message || `Request failed (${response.status})`);
            error.status = response.status;
            throw error;
        }

        return response.json();
    }

    function avatarMark() {
        const el = document.createElement('span');
        el.className = 'chat-host-avatar';
        el.setAttribute('aria-hidden', 'true');
        return el;
    }

    function bubble(role, text) {
        const wrap = document.createElement('div');
        wrap.className =
            role === 'guest' ? 'flex justify-end' : 'flex items-end justify-start gap-2';

        if (role !== 'guest') {
            wrap.appendChild(avatarMark());
        }

        const inner = document.createElement('div');
        inner.className = role === 'guest' ? 'chat-bubble is-guest' : 'chat-bubble is-host';
        inner.textContent = text;

        wrap.appendChild(inner);
        return wrap;
    }

    function card(children) {
        const wrap = document.createElement('div');
        wrap.className = 'flex justify-start';
        const inner = document.createElement('div');
        inner.className = 'w-full max-w-[92%] space-y-2';
        children.forEach((c) => inner.appendChild(c));
        wrap.appendChild(inner);
        return wrap;
    }

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));

    /** "24 classroom · 18 U-shape": the first thing anyone planning a training asks. */
    function layoutsLabel(room) {
        return (room.seating_layouts || [])
            .slice(0, 3)
            .map((layout) => `${layout.capacity} ${String(layout.type).replace('_', '-')}`)
            .join(' · ');
    }

    function roomResultCard(room) {
        const el = document.createElement('div');
        el.className = 'chat-card';
        const facts = [room.size_sqm ? `${room.size_sqm} m²` : '', `${room.capacity} ${config.labels.maxParticipants}`, room.floor_label].filter(Boolean).join(' · ');
        el.innerHTML = `
            ${room.thumbnail_url ? `<img src="${escapeHtml(room.thumbnail_url)}" alt="${escapeHtml(room.name)}" class="h-28 w-full object-cover">` : ''}
            <div class="p-3">
                <p class="chat-card-tag">${escapeHtml(facts)}</p>
                <p class="mt-1 font-semibold">${escapeHtml(room.name)}</p>
                <p class="mt-1 text-sm font-semibold">${money(room.total_price)} <span class="font-normal opacity-60">/ ${room.days} ${config.labels.day}</span></p>
                ${layoutsLabel(room) ? `<p class="mt-1 text-xs opacity-70">${escapeHtml(layoutsLabel(room))}</p>` : ''}
                ${room.discount_percent > 0 ? `<p class="chat-card-tag mt-1">−${room.discount_percent}% ${config.labels.discount}</p>` : ''}
                <button type="button" class="chat-card-button" data-detail-slug="${escapeHtml(room.room_slug)}">
                    ${config.labels.viewDetails}
                </button>
            </div>
        `;
        el.querySelector('[data-detail-slug]').addEventListener('click', () => {
            sendMessage(config.labels.roomDetailsQuestion.replace(':room', room.name));
        });
        return el;
    }

    function roomDetailCard(room) {
        const el = document.createElement('div');
        el.className = 'chat-card';

        const images = (room.images || [])
            .slice(0, 4)
            .map((img) => `<img src="${escapeHtml(img.url)}" alt="${escapeHtml(img.alt || room.name)}" class="h-16 w-full rounded object-cover">`)
            .join('');

        el.innerHTML = `
            <div class="p-3">
                <p class="chat-card-tag">${escapeHtml([room.floor_label, room.size_sqm ? `${room.size_sqm} m²` : ''].filter(Boolean).join(' · '))}</p>
                <p class="mt-1 font-semibold">${escapeHtml(room.name)}</p>
                <p class="mt-1 text-xs opacity-70">${escapeHtml(room.description || '')}</p>
                <div class="mt-2 grid grid-cols-4 gap-1">${images}</div>
                <dl class="mt-2 grid grid-cols-2 gap-1 text-xs opacity-70">
                    <div>${room.capacity} ${config.labels.maxParticipants}</div>
                    <div>${room.catering_included ? config.labels.cateringIncluded : config.labels.noCatering}</div>
                    <div class="col-span-2">${escapeHtml(layoutsLabel(room))}</div>
                </dl>
            </div>
        `;
        return el;
    }

    function availabilityCard(payload) {
        const el = document.createElement('div');
        el.className = 'chat-card p-3';

        if (!payload.available) {
            el.innerHTML = `<p class="text-sm opacity-70">${config.labels.noAvailability}</p>`;
            return el;
        }

        const q = payload.quote;
        el.innerHTML = `
            <p class="font-semibold">${escapeHtml(q.name)}</p>
            <p class="chat-card-tag mt-1">${q.start_date} → ${q.end_date} · ${q.days} ${config.labels.day}</p>
            ${q.discount_percent > 0 ? `<p class="mt-1 text-xs opacity-70"><s>${money(q.subtotal)}</s> · −${q.discount_percent}% ${config.labels.discount}</p>` : ''}
            <p class="mt-1 text-base font-semibold">${money(q.grand_total)}</p>
        `;
        return el;
    }

    function bookingConfirmationCard(payload) {
        const b = payload.booking;
        const el = document.createElement('div');
        el.className = 'chat-card p-3';
        el.style.borderLeft = '4px solid var(--marker)';
        el.innerHTML = `
            <p class="text-sm font-semibold">${config.labels.bookingReceived}</p>
            <p class="chat-card-tag mt-1">${config.labels.reference}: ${escapeHtml(b.booking_reference)}</p>
            <p class="mt-1 text-xs opacity-70">${escapeHtml(b.name)} · ${b.start_date} → ${b.end_date} · ${b.days} ${config.labels.day}</p>
            <p class="mt-1 text-sm font-semibold">${money(b.total_price)}</p>
        `;
        return el;
    }

    function handoverCard() {
        const el = document.createElement('div');
        el.className = 'chat-card p-3 text-xs';
        el.style.borderLeft = '4px solid #f3b743';
        el.textContent = config.labels.handedOver;
        return el;
    }

    function renderUiPayload(uiPayload) {
        if (!uiPayload || !uiPayload.length) return;

        uiPayload.forEach((payload) => {
            if (payload.type === 'room_results') {
                messagesEl.appendChild(card(payload.rooms.map(roomResultCard)));
            } else if (payload.type === 'room_detail') {
                messagesEl.appendChild(card([roomDetailCard(payload.room)]));
            } else if (payload.type === 'availability') {
                messagesEl.appendChild(card([availabilityCard(payload)]));
            } else if (payload.type === 'booking_confirmation') {
                messagesEl.appendChild(card([bookingConfirmationCard(payload)]));
            } else if (payload.type === 'handover') {
                messagesEl.appendChild(card([handoverCard()]));
            }
        });
    }

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function setBusy(value) {
        busy = value;
        const disabled = busy || !ready || handedOver;
        inputEl.disabled = disabled;
        submitEl.disabled = disabled;
        if (micEl) micEl.disabled = disabled;
        if (voiceEl) voiceEl.disabled = !ready;
        if (callEl) callEl.disabled = !ready || handedOver;
        if (disabled) stopListening({ discard: true });
        if (launcher) launcher.disabled = busy || !ready;
        root.setAttribute('aria-busy', String(busy));
        document.body.classList.toggle('is-thinking', busy);
        if (thinkingIndicator) {
            thinkingIndicator.hidden = !busy;
        }
        document.querySelectorAll('[data-hero-quick-message], [data-ask-ai-button], [data-quick-message]')
            .forEach((button) => { button.disabled = disabled; });
        submitEl.textContent = busy ? config.labels.thinking : config.labels.send;
        if (busy) scrollToBottom();
    }

    function showHandedOverBanner() {
        handedOver = true;
        endCall({ quiet: true });
        statusBanner.textContent = config.labels.handedOver;
        statusBanner.classList.remove('hidden');
        setChatStatus(config.labels.statusWaiting, 'waiting');
        setBusy(busy);
        startPolling();
    }

    function clearHandedOverBanner() {
        handedOver = false;
        statusBanner.classList.add('hidden');
        setBusy(busy);
        stopPolling();
    }

    function startPolling() {
        if (pollTimer) return;
        pollTimer = setInterval(pollForStaffReplies, 4000);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    async function pollForStaffReplies() {
        const guestToken = localStorage.getItem(config.storageKey);
        if (!guestToken) return;

        try {
            const response = await fetch(`${config.historyUrl}?guest_token=${encodeURIComponent(guestToken)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) return;

            const data = await response.json();

            if (data.messages.length > knownMessageCount) {
                const newMessages = data.messages.slice(knownMessageCount);
                newMessages.forEach(renderMessage);
                if (newMessages.some((message) => message.role === 'staff')) {
                    setChatStatus(config.labels.statusReplied, 'replied');
                }
                window.venueSound?.play('incoming');
                knownMessageCount = data.messages.length;
                scrollToBottom();
            }

            if (data.status !== 'handed_over') {
                clearHandedOverBanner();
            }
        } catch {
            // transient network hiccup — try again on the next tick
        }
    }

    function renderMessage(message) {
        if (message.role === 'guest') {
            messagesEl.appendChild(bubble('guest', message.content));
        } else if (message.role === 'assistant') {
            if (message.content) {
                messagesEl.appendChild(bubble('assistant', message.content));
            }
            renderUiPayload(message.ui_payload);
            const chips = actionChips(message.suggested_actions);
            if (chips) messagesEl.appendChild(chips);
        } else if (message.role === 'staff') {
            messagesEl.appendChild(card([staffBubble(message.content)]));
            setChatStatus(config.labels.statusReplied, 'replied');
        } else if (message.role === 'system') {
            messagesEl.appendChild(bubble('assistant', message.content));
        }
    }

    function quickMenuCard() {
        const template = document.querySelector('[data-quick-menu-items]');
        if (!template) return null;

        const el = document.createElement('div');
        el.className = 'chat-card';

        const heading = document.createElement('p');
        heading.className = 'chat-card-tag border-b border-[var(--line)] px-3 py-2';
        heading.textContent = config.labels.menuHeading;
        el.appendChild(heading);

        const list = document.createElement('div');
        list.className = 'divide-y divide-[var(--line)]';

        template.content.querySelectorAll('[data-quick-message]').forEach((source) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'flex w-full items-center justify-between px-3 py-2.5 text-left text-sm hover:bg-[#ffd84a55]';
            item.innerHTML = `<span>${source.textContent}</span><span class="opacity-40">→</span>`;
            item.addEventListener('click', () => sendMessage(source.dataset.quickMessage));
            list.appendChild(item);
        });

        el.appendChild(list);
        return el;
    }

    function staffBubble(text) {
        const el = document.createElement('div');
        el.className = 'chat-bubble is-host';
        el.style.borderLeft = '3px solid #5fb8e0';
        el.innerHTML = `<p class="chat-card-tag mb-0.5" style="color:#2f7fa3">${config.labels.team}</p>`;
        el.append(document.createTextNode(text));
        return el;
    }

    const sceneNames = { home: 'reception', lobby: 'reception', info: 'reception', rooms: 'rooms', room: 'room_detail', facilities: 'facilities', facility: 'facility_detail', reservation: 'reservation', team: 'handover' };

    /**
     * Where the guest is in the venue, so the coordinator can answer for "this
     * room" or the booking on screen. Never includes name or contact data.
     */
    function uiContext() {
        const pageScene = document.querySelector('[data-lobby]')?.dataset.scene || 'lobby';
        const context = { scene: sceneNames[pageScene] || 'reception' };

        const lastSegment = decodeURIComponent(window.location.pathname.split('/').pop());
        if (pageScene === 'room') context.selected_room = lastSegment;
        if (pageScene === 'facility') context.selected_facility = Number(lastSegment);

        if (pageScene === 'reservation') {
            try {
                const draft = JSON.parse(sessionStorage.getItem(`reservation_draft_${root.dataset.venueSlug}`) || 'null');
                const { start_date, end_date, participants, rooms, room_slug } = draft?.values || {};
                context.reservation = { start_date, end_date, participants, rooms, room_slug };
                if (room_slug) context.selected_room = room_slug;
            } catch { /* no draft to share */ }
        }

        return context;
    }

    function actionChips(actions) {
        if (!actions || !actions.length) return null;

        const roomUrl = (slug) => config.roomUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
        const reservationUrl = (slug) => config.reservationUrlTemplate.replace('__SLUG__', encodeURIComponent(slug));
        const targets = {
            view_room: [config.labels.viewDetails, (action) => roomUrl(action.room)],
            reserve: [config.labels.bookNow, (action) => reservationUrl(action.room)],
            team: [config.labels.team, () => config.teamUrl],
        };

        const wrap = document.createElement('div');
        wrap.className = 'flex flex-wrap gap-2 pl-10';

        actions.forEach((action) => {
            const target = targets[action.action];
            if (!target) return;
            const link = document.createElement('a');
            link.href = target[1](action);
            link.className = 'chat-chip';
            link.textContent = target[0];
            link.addEventListener('click', (event) => {
                closePanel({ confirmDraft: false, restoreFocus: false });

                // Another page: move on the way the agenda does. A panel on
                // this page is just a hash change, so leave it to the browser.
                if (link.pathname !== window.location.pathname && window.venueStage) {
                    event.preventDefault();
                    window.venueStage.leave(link.href);
                }
            });
            wrap.appendChild(link);
        });

        return wrap.childElementCount ? wrap : null;
    }

    function errorCard(text, err) {
        const el = document.createElement('div');
        el.className = 'chat-card p-3 text-sm';
        el.style.borderLeft = '3px solid var(--danger)';

        const message = document.createElement('p');
        message.textContent = err.status === 429 ? config.labels.slow : config.labels.error;

        const actions = document.createElement('div');
        actions.className = 'mt-3 flex flex-wrap gap-2';

        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'chat-mini-button is-primary';
        retry.textContent = config.labels.retry;
        retry.addEventListener('click', () => {
            el.remove();
            sendMessage(text, { retry: true });
        });

        const team = document.createElement('a');
        team.href = config.teamUrl;
        team.className = 'chat-mini-button';
        team.textContent = config.labels.team;
        team.addEventListener('click', (event) => {
            closePanel({ confirmDraft: false, restoreFocus: false });

            if (window.venueStage) {
                event.preventDefault();
                window.venueStage.leave(team.href);
            }
        });

        actions.append(retry, team);
        el.append(message, actions);
        return el;
    }

    async function sendMessage(text, { retry = false, spoken = false } = {}) {
        if (!text.trim() || handedOver || busy || !ready) return;

        stopReading();

        const guestToken = localStorage.getItem(config.storageKey);
        if (!guestToken) return;

        openPanel();
        if (!retry) messagesEl.appendChild(bubble('guest', text));
        window.venueSound?.play('sent');
        scrollToBottom();
        setBusy(true);
        const endThinking = aiState.track('thinking');

        try {
            const data = await api(config.messageUrl, { guest_token: guestToken, message: text, ...uiContext() });
            renderMessage(data.message);
            if (inCall) {
                // In a call the coordinator always answers aloud, then the mic opens again by itself.
                lastActivity = Date.now();
                if (data.status === 'handed_over') endCall({ quiet: true });
                else if (data.message.content) readAloud(data.message.content, continueCall);
                else continueCall();
            } else if (voiceReplies || spoken) {
                readAloud(data.message.content);
            }
            setChatStatus(config.labels.statusSent, 'sent');
            window.venueSound?.play('incoming');
            knownMessageCount += 2; // the guest message just sent + the reply just rendered
            if (data.status === 'handed_over') {
                showHandedOverBanner();
            }
        } catch (err) {
            messagesEl.appendChild(errorCard(text, err));
            endCall({ quiet: true });
        } finally {
            endThinking();
            setBusy(false);
            scrollToBottom();
        }
    }

    async function boot() {
        let guestToken = localStorage.getItem(config.storageKey);

        if (!guestToken) {
            const data = await api(config.startUrl, { locale: config.locale });
            guestToken = data.guest_token;
            localStorage.setItem(config.storageKey, guestToken);
            messagesEl.appendChild(bubble('assistant', config.labels.intro));
            const menu = quickMenuCard();
            if (menu) messagesEl.appendChild(card([menu]));
            return;
        }

        try {
            const response = await fetch(`${config.historyUrl}?guest_token=${encodeURIComponent(guestToken)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) throw new Error('history_unavailable');

            const data = await response.json();

            if (!data.messages.length) {
                messagesEl.appendChild(bubble('assistant', config.labels.intro));
                const menu = quickMenuCard();
                if (menu) messagesEl.appendChild(card([menu]));
            } else {
                data.messages.forEach(renderMessage);
            }
            knownMessageCount = data.messages.length;

            if (data.status === 'handed_over') {
                showHandedOverBanner();
            }
            if (data.messages.some((message) => message.role === 'staff')) {
                setChatStatus(config.labels.statusReplied, 'replied');
            }
        } catch {
            localStorage.removeItem(config.storageKey);
            return boot();
        }

        scrollToBottom();
    }

    // ───────────── voice (mic, read aloud, call) ─────────────
    // Voice input: the browser's speech recognition turns what the guest says
    // into text, which then goes through the same path as a typed message.
    // The button stays hidden where the browser has no speech recognition.
    const SpeechRecognitionClass = window.SpeechRecognition || window.webkitSpeechRecognition;
    let recognition = null;
    let micFailure = null;
    let micDiscard = false;

    function setListening(value) {
        micEl.classList.toggle('is-listening', value);
        micEl.setAttribute('aria-pressed', String(value));
        const label = value ? config.labels.micListening : config.labels.mic;
        micEl.setAttribute('aria-label', label);
        micEl.title = label;
        inputEl.placeholder = value ? config.labels.micListening : config.labels.placeholder;

    }

    function stopListening({ discard = false } = {}) {
        micDiscard = discard;
        if (discard) recognition?.abort();
        else recognition?.stop();
    }

    function startListening() {
        if (!SpeechRecognitionClass || recognition || !ready || busy || handedOver) return;

        stopReading();
        window.dispatchEvent(new CustomEvent('venue:chat-mic-start'));

        const session = new SpeechRecognitionClass();
        const startedAt = Date.now();
        let transcript = '';
        micFailure = null;
        micDiscard = false;
        session.lang = speechLocales[config.locale] || 'en-US';
        session.interimResults = true;
        session.continuous = false;
        session.maxAlternatives = 1;

        let earlyTimer = null;
        session.onresult = (event) => {
            transcript = Array.from(event.results).map((result) => result[0].transcript).join('').trim();
            inputEl.value = transcript;

            // A clear menu/language command is acted on as soon as it is recognised, without the silence timeout.
            window.clearTimeout(earlyTimer);
            const finished = Array.from(event.results).every((result) => result.isFinal !== false);
            if (finished || !decisiveAction(transcript)) return;

            earlyTimer = window.setTimeout(() => {
                if (recognition !== session || busy || handedOver) return;
                const hint = document.querySelector('[data-nav-mic]')?.dataset ?? {};
                if (!performNav(decisiveAction(transcript), { opening: hint.opening, here: hint.here })) return;

                micDiscard = true;
                inputEl.value = '';
                stopReading();
                session.abort();
                if (inCall) continueCall();
            }, earlyDelay(transcript));
        };
        session.onerror = (event) => {
            micFailure = event.error;
        };
        session.onend = () => {
            window.clearTimeout(earlyTimer);
            recognition = null;
            setListening(false);

            if (micDiscard) return;

            if (micFailure === 'not-allowed' || micFailure === 'service-not-allowed') {
                endCall({ quiet: true });
                setChatStatus(config.labels.micDenied, 'error');
            } else if (!transcript && micFailure === 'aborted' && inCall) {
                // The browser cut the mic short (another recognition started, or the voice began): a call never stays dead.
                continueCall();
            } else if (!transcript && micFailure !== 'aborted') {
                if (inCall) {
                    // Nobody spoke. The mic stays on for a natural conversation, but never open for nothing:
                    // hang up after two minutes of silence, or when the browser keeps refusing to listen.
                    fastFails = Date.now() - startedAt < 1500 ? fastFails + 1 : 0;
                    if (fastFails >= 3 || Date.now() - lastActivity >= CALL_IDLE_MS) endCall();
                    else continueCall();
                } else {
                    setChatStatus(config.labels.micNoSpeech, 'error');
                }
            } else if (transcript && !busy && !handedOver) {
                fastFails = 0;
                lastActivity = Date.now();
                inputEl.value = '';

                if (handleVoiceCommand(transcript)) {
                    // "next photo", "close": done right here, no round trip to the AI.
                    if (inCall) continueCall();
                } else {
                    sendMessage(transcript, { spoken: true });
                }
            }
        };

        recognition = session;
        setListening(true);
        try {
            session.start();
        } catch {
            recognition = null;
            setListening(false);
        }
    }

    function toggleMic() {
        unlockVoice(); // a tap now lets the spoken answer start later on iPhone
        if (recognition) stopListening();
        else startListening();
    }

    if (micEl && SpeechRecognitionClass) {
        micEl.hidden = false;
        micEl.addEventListener('click', toggleMic);
    }

    // Voice replies: the coordinator reads its answers aloud (device voice, or the site's cloud voice when switched on).
    // Off by default and remembered per browser; when the guest speaks with the mic the answer is read once regardless.
    const voiceStorageKey = 'venue_voice_reply';
    const voiceLocale = speechLocales[config.locale] || 'en-US';
    let voiceReplies = false;
    try {
        voiceReplies = localStorage.getItem(voiceStorageKey) === 'on';
    } catch {
        voiceReplies = false;
    }

    function stopReading() {
        stopVoice();
        voiceEl?.classList.remove('is-speaking');
    }

    function readAloud(text, then) {
        if (!text || !isOpen) return;

        sayAloud(text, {
            lang: voiceLocale,
            preference: 'female',
            onstart: () => voiceEl?.classList.add('is-speaking'),
            onend: () => {
                voiceEl?.classList.remove('is-speaking');
                lastActivity = Date.now();
                then?.();
            },
        });
    }

    // Voice call: one tap, then talk. The coordinator greets, listens, answers aloud and listens again,
    // until the guest hangs up (tap again), closes the chat, or two rounds pass in silence.
    let inCall = false;
    let lastActivity = Date.now();
    let fastFails = 0;
    const CALL_IDLE_MS = 120000;
    const HANDSFREE_KEY = 'venue_handsfree';

    function handleVoiceCommand(text) {
        // Switching menu or language by voice works from the chat and the call too, even mid-conversation.
        const navigation = interpretNav(text);
        if (navigation && (navigation.type === 'menu' || navigation.type === 'lang')) {
            const hint = document.querySelector('[data-nav-mic]')?.dataset ?? {};
            if (performNav(navigation, { opening: hint.opening, here: hint.here })) {
                stopReading();
                return true;
            }
        }

        return false;
    }

    function renderCallButton() {
        if (!callEl) return;

        const label = inCall ? config.labels.callOn : config.labels.call;
        callEl.classList.toggle('is-calling', inCall);
        callEl.setAttribute('aria-pressed', String(inCall));
        callEl.setAttribute('aria-label', label);
        callEl.title = label;
    }

    function continueCall() {
        if (!inCall) return;
        window.setTimeout(() => {
            if (inCall && !busy && !recognition) startListening();
        }, 350);
    }

    function endCall({ quiet = false } = {}) {
        if (!inCall) return;

        inCall = false;
        try {
            sessionStorage.removeItem(HANDSFREE_KEY);
        } catch {
            // the flag is only a convenience
        }
        stopListening({ discard: true });
        stopReading();
        renderCallButton();
        if (!quiet) setChatStatus(config.labels.callEnded, 'sent');
    }

    function startCall({ resume = false } = {}) {
        if (inCall || !ready || busy || handedOver || !SpeechRecognitionClass) return;

        unlockVoice();
        openPanel();
        inCall = true;
        lastActivity = Date.now();
        fastFails = 0;
        setChatStatus('', '');
        renderCallButton();
        try {
            sessionStorage.setItem(HANDSFREE_KEY, 'on');
        } catch {
            // the flag is only a convenience
        }

        // The greeting is the chat's own intro line; when resuming on another page, or with nothing to say, the mic simply opens.
        if (!resume && knownMessageCount === 0 && config.labels.intro) readAloud(config.labels.intro, continueCall);
        else startListening();
    }

    function toggleCall() {
        if (inCall) endCall();
        else startCall();
    }

    // The mic should never keep listening in a hidden tab: pause there, carry on when the guest comes back.
    document.addEventListener('visibilitychange', () => {
        if (!inCall) return;
        if (document.hidden) {
            stopListening({ discard: true });
            stopReading();
        } else {
            lastActivity = Date.now();
            continueCall();
        }
    });

    // Moving to another page in the same visit: pick the conversation up again, but only where the browser
    // already allows the microphone (a first visit always needs one tap).
    async function resumeCall() {
        let wanted = false;
        try {
            wanted = sessionStorage.getItem(HANDSFREE_KEY) === 'on';
        } catch {
            wanted = false;
        }
        if (!wanted || !SpeechRecognitionClass || !navigator.permissions?.query) return;

        try {
            const status = await navigator.permissions.query({ name: 'microphone' });
            if (status.state === 'granted') startCall({ resume: true });
        } catch {
            // no permission API (Safari): the guest taps again
        }
    }

    if (callEl && SpeechRecognitionClass) {
        // A call without a voice to answer would be silent: show the button only where the language can be spoken.
        canSpeakLocale(speechLocales[config.locale] || 'en-US').then((possible) => {
            callEl.hidden = !possible;
        });
        renderCallButton();
        callEl.addEventListener('click', toggleCall);
    }

    function renderVoiceButton() {
        if (!voiceEl) return;

        const label = voiceReplies ? config.labels.voiceOn : config.labels.voice;
        voiceEl.classList.toggle('is-on', voiceReplies);
        voiceEl.setAttribute('aria-pressed', String(voiceReplies));
        voiceEl.setAttribute('aria-label', label);
        voiceEl.title = label;
    }

    if (voiceEl) {
        canSpeakLocale(voiceLocale).then((possible) => {
            voiceEl.hidden = !possible;
            renderVoiceButton();
        });
        voiceEl.addEventListener('click', () => {
            voiceReplies = !voiceReplies;
            try {
                localStorage.setItem(voiceStorageKey, voiceReplies ? 'on' : 'off');
            } catch {
                // remembering the choice is best effort
            }
            renderVoiceButton();
            if (voiceReplies) unlockVoice();
            else stopReading();
        });
    }

    formEl.addEventListener('submit', (event) => {
        event.preventDefault();
        unlockVoice();
        if (!ready || busy || handedOver || !inputEl.value.trim()) return;
        const text = inputEl.value;
        inputEl.value = '';
        sendMessage(text);
    });

    document.querySelectorAll('[data-ask-ai-button]').forEach((button) => {
        button.addEventListener('click', () => {
            const roomCard = button.closest('[data-room-card]');
            const roomName = roomCard?.dataset.roomName || '';
            openPanel();
            sendMessage(`Tell me more about the ${roomName}`);
        });
    });

    // Hero quick-start menu — same topics as the in-chat menu, always
    // visible up front so guests see what the AI can do immediately.
    document.querySelectorAll('[data-hero-quick-message]').forEach((button) => {
        button.addEventListener('click', () => {
            openPanel();
            sendMessage(button.dataset.heroQuickMessage);
        });
    });

    // A menu pick in the same scene: the coordinator answers right where the guest stands.
    window.addEventListener('coordinator:ask', (event) => sendMessage(event.detail.message));

    // Voice navigation (header mic): anything that is not a menu command goes to the coordinator, answered aloud.
    window.addEventListener('venue:voice-ask', (event) => {
        unlockVoice();
        if (!ready || busy || handedOver) return;
        openPanel();
        sendMessage(event.detail.message, { spoken: true });
    });

    setBusy(true);
    boot().then(() => {
        ready = true;
        scrollToBottom();
    }).catch(() => {
        statusBanner.textContent = root.dataset.labelConnectionError;
        statusBanner.classList.remove('hidden');
        messagesEl.appendChild(bubble('assistant', config.labels.intro));
    }).finally(() => {
        setBusy(false);

        // The guest chose this topic from the menu on the previous scene:
        // let the new scene settle for a beat, then carry on the conversation.
        const topic = window.takePendingCoordinatorTopic?.();
        if (topic && ready) window.setTimeout(() => sendMessage(topic), 650);
        if (ready) resumeCall();
    });
}

document.addEventListener('DOMContentLoaded', initCoordinator);

function initRoomGallery() {
    document.querySelectorAll('[data-room-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-room-gallery-main]');
        const thumbs = [...gallery.querySelectorAll('[data-room-thumb]')];
        if (!main) return;

        thumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                main.src = thumb.dataset.src;
                main.alt = thumb.dataset.alt || '';
                thumbs.forEach((other) => other.toggleAttribute('aria-current', other === thumb));
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', initRoomGallery);
