        <div id="coordinator-app"
            class="stage-chat"
            data-inline="true"
            data-label-connection-error="{{ $lobby['connection_error'] }}"
            data-venue-slug="{{ $venue->slug }}"
            data-locale="{{ $locale }}"
            data-start-url="{{ route('coordinator.start', $venue->slug) }}"
            data-message-url="{{ route('coordinator.message', $venue->slug) }}"
            data-history-url="{{ route('coordinator.history', $venue->slug) }}"
            data-storage-key="coordinator_token_{{ $venue->slug }}"
            data-label-placeholder="{{ $labels['chat_placeholder'] }}"
            data-label-send="{{ $labels['chat_send'] }}"
            data-label-mic="{{ $labels['chat_mic'] }}"
            data-label-mic-listening="{{ $labels['chat_mic_listening'] }}"
            data-label-mic-denied="{{ $labels['chat_mic_denied'] }}"
            data-label-mic-nospeech="{{ $labels['chat_mic_nospeech'] }}"
            data-label-voice="{{ $labels['chat_voice'] }}"
            data-label-voice-on="{{ $labels['chat_voice_on'] }}"
            data-label-call="{{ $labels['chat_call'] }}"
            data-label-call-on="{{ $labels['chat_call_on'] }}"
            data-label-call-ended="{{ $labels['chat_call_ended'] }}"
            data-label-talk-hint="{{ $labels['chat_talk_hint'] }}"
            data-tts-enabled="{{ config('services.tts.enabled') && config('services.tts.api_key') ? '1' : '0' }}"
            data-tts-url="{{ route('coordinator.speech', $venue->slug) }}"
            data-label-open="{{ $labels['chat_open'] }}"
            data-label-close="{{ $labels['chat_close'] }}"
            data-label-intro="{{ $labels['chat_intro'] }}"
            data-label-catering-included="{{ $labels['catering_included'] }}"
            data-label-max-participants="{{ $labels['max_participants'] }}"
            data-label-no-catering="{{ $labels['chat_no_catering'] }}"
            data-label-day="{{ $labels['chat_day'] }}"
            data-label-discount="{{ $labels['chat_discount'] }}"
            data-label-no-availability="{{ $labels['chat_no_availability'] }}"
            data-label-booking-received="{{ $labels['chat_booking_received'] }}"
            data-label-reference="{{ $labels['chat_reference'] }}"
            data-label-thinking="{{ $labels['thinking'] }}"
            data-label-handed-over="{{ $labels['handed_over'] }}"
            data-label-status-sent="{{ $labels['chat_status_sent'] }}"
            data-label-status-waiting="{{ $labels['chat_status_waiting'] }}"
            data-label-status-replied="{{ $labels['chat_status_replied'] }}"
            data-label-draft-title="{{ $labels['chat_draft_title'] }}"
            data-label-draft-body="{{ $labels['chat_draft_body'] }}"
            data-label-draft-keep="{{ $labels['chat_draft_keep'] }}"
            data-label-draft-discard="{{ $labels['chat_draft_discard'] }}"
            data-label-view-details="{{ $labels['view_details'] }}"
            data-label-room-details-question="{{ $labels['room_details_question'] }}"
            data-label-book-now="{{ $labels['book_now'] }}"
            data-label-menu-heading="{{ $labels['menu_heading'] }}"
            data-label-team="{{ $labels['menu_team'] }}"
            data-label-error="{{ $labels['chat_error'] }}"
            data-label-slow="{{ $labels['chat_slow'] }}"
            data-label-retry="{{ $labels['chat_retry'] }}"
            data-currency="{{ $currency }}"
            data-lobby-url="{{ route('venue.show', ['venueSlug' => $venue->slug, 'lang' => $locale]) }}"
            data-room-url="{{ route('venue.room', ['venueSlug' => $venue->slug, 'roomSlug' => '__SLUG__', 'lang' => $locale]) }}"
            data-team-url="{{ route('venue.team', ['venueSlug' => $venue->slug, 'lang' => $locale]) }}"
            data-reservation-url="{{ route('venue.reservation', ['venueSlug' => $venue->slug, 'lang' => $locale, 'room' => '__SLUG__']) }}"
        >
            <section id="coordinator-chat-log" class="chat-log" aria-label="{{ $labels['chat_heading'] }}" aria-hidden="true">
                <header class="chat-log-header">
                    <span class="chat-host-avatar" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <p class="chat-log-title">
                            {{ $labels['chat_heading'] }}
                            <span class="status-dot" aria-hidden="true"></span>
                        </p>
                        <p class="chat-log-subtitle">{{ $labels['chat_subtitle'] }}</p>
                        <p data-chat-status class="chat-status" aria-live="polite" hidden></p>
                    </div>
                    <button type="button" data-chat-close class="chat-log-close" aria-label="{{ $labels['chat_close'] }}"><span aria-hidden="true">×</span></button>
                </header>

                <div data-messages role="log" aria-live="polite" aria-label="{{ $labels['chat_heading'] }}" class="chat-log-messages space-y-3"></div>

                <div data-thinking-indicator class="chat-thinking" role="status" hidden>
                    <span class="chat-host-avatar" aria-hidden="true"></span>
                    <span class="chat-thinking-bubble">
                        <span class="chat-thinking-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                        <span>{{ $labels['thinking'] }}</span>
                    </span>
                </div>

                <div data-status-banner class="hidden border-t border-rose-200 bg-rose-50 px-4 py-2 text-xs text-rose-800"></div>
            </section>

            <form data-chat-form data-chat-composer class="chat-bar" aria-hidden="true">
                <input
                    type="text"
                    data-chat-input
                    aria-label="{{ $labels['chat_placeholder'] }}"
                    maxlength="4000"
                    placeholder="{{ $labels['chat_placeholder'] }}"
                    autocomplete="off"
                >
                <button type="button" data-chat-mic class="chat-mic" aria-label="{{ $labels['chat_mic'] }}" aria-pressed="false" title="{{ $labels['chat_mic'] }}" hidden>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>
                </button>
                <button type="button" data-chat-call class="chat-call" aria-label="{{ $labels['chat_call'] }}" aria-pressed="false" title="{{ $labels['chat_call'] }}" hidden>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                </button>
                <button type="button" data-chat-voice class="chat-voice" aria-label="{{ $labels['chat_voice'] }}" aria-pressed="false" title="{{ $labels['chat_voice'] }}" hidden>
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                </button>
                <button type="submit" data-chat-submit>{{ $labels['chat_send'] }}</button>
            </form>

            <div data-draft-dialog class="chat-draft-dialog" hidden aria-hidden="true" role="dialog" aria-modal="false" aria-labelledby="chat-draft-title">
                <p id="chat-draft-title" data-draft-title class="font-semibold">{{ $labels['chat_draft_title'] }}</p>
                <p data-draft-body class="mt-1 text-xs leading-relaxed opacity-80">{{ $labels['chat_draft_body'] }}</p>
                <div class="mt-3 flex justify-end gap-2">
                    <button type="button" data-draft-keep class="chat-mini-button">{{ $labels['chat_draft_keep'] }}</button>
                    <button type="button" data-draft-discard class="chat-mini-button is-primary">{{ $labels['chat_draft_discard'] }}</button>
                </div>
            </div>

            <button type="button" data-chat-launcher class="chat-launcher" aria-controls="coordinator-chat-log" aria-expanded="false">
                <span class="chat-launcher-avatar" aria-hidden="true"></span>
                <span class="chat-launcher-text"><span class="chat-launcher-label">{{ $labels['chat_heading'] }}</span><span>{{ $labels['chat_open'] }}</span></span>
                <span class="chat-launcher-arrow" aria-hidden="true">↗</span>
            </button>

        </div>
