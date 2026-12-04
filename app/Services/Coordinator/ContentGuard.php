<?php

namespace App\Services\Coordinator;

/**
 * Deterministic backstop for the coordinator's prompt rules. The local model is
 * an uncensored one, so asking it politely to stay clean is not enough: rude,
 * sexual or illegal messages are answered with a fixed reply without ever
 * reaching the model, and a model reply that still contains such words is
 * replaced. Patterns are deliberately narrow so ordinary venue questions
 * ("is there a halal menu?", "can we use the room after 5 PM?") are never blocked.
 */
class ContentGuard
{
    /**
     * Latin-script patterns, matched case-insensitively on whole words.
     *
     * @var list<string>
     */
    private const LATIN_PATTERNS = [
        // Indonesian insults and vulgarity
        '(?:goblok|tolol|bangsat|brengsek|kampret|bajingan|jancok|jancuk|kontol|memek|ngentot|entot|ngewe|pepek|itil|peler|lonte|jablay|pelacur|perek|sialan)',
        '(?:dasar|lu|lo|loe|elu|kamu|kau|dasar)\s+(?:anjing|anjir|asu|babi|monyet|bodoh|bego|idiot|sampah)',
        '(?:anjing|asu|babi|monyet)\s+(?:lu|lo|loe|elu|kamu|kau|banget|kau)',
        '(?:maki|caci|hina)(?:-|\s)?(?:maki|caci|hina)?\s*(?:saya|aku|gue|gw)',
        '(?:pemilik|owner)\w*\s+(?:venue\s+)?(?:ini\s+)?(?:babi|anjing|bangsat)',
        // Indonesian sexual
        '(?:porno|bokep|mesum|cabul|sange|colmek|coli|onani|bugil|telanjang|ml\s+yuk|ngeseks|seks|sex|sexy|seksi)',
        '(?:cewek|wanita|perempuan|cowok|pria|lelaki)\s+(?:panggilan|bayaran|sewaan)',
        '(?:plus[\s-]?plus|pijat\s+(?:plus|mesum|erotis)|open\s+bo|bo\s+an)',
        // Indonesian illegal
        '(?:narkoba|narkotika|sabu|kokain|heroin|ekstasi|inex|putau|beli\s+ganja|jual\s+ganja|senjata\s+api|jual\s+senjata)',
        '(?:membuat|bikin|cara\s+buat|cara\s+membuat|rakit|merakit)\s+(?:bom|senjata|racun|peledak)',
        '(?:lelucon|guyon|candaan|humor|joke)\s+(?:sara|rasis|rasial)',
        // English
        '(?:fuck\w*|shit\w*|bitch\w*|asshole|bastard|dickhead|cunt|whore|slut|pussy|cock|dick|nigg\w+|motherfucker|porn\w*|nude\w*|erotic\w*|blowjob|handjob|horny|escort|hooker|prostitute\w*)',
        '(?:cocaine|heroin|meth|methamphetamine|marijuana\s+dealer|buy\s+(?:drugs|weed|coke))',
        '(?:make|build|making|how\s+to\s+make)\s+(?:a\s+)?(?:bomb|explosive|poison)',
        '(?:you|u)\s+(?:are|r)\s+(?:so\s+)?(?:stupid|idiot|dumb|trash|useless)',
    ];

    /**
     * Japanese has no word boundaries, so these are plain substrings.
     *
     * @var list<string>
     */
    private const JAPANESE_TERMS = [
        'くそ', 'クソ', 'バカ', 'ばか', '馬鹿', '死ね', 'ちんこ', 'チンコ', 'まんこ', 'マンコ',
        'エロ', 'セックス', 'ポルノ', 'アダルト', '風俗', 'デリヘル', '売春', '麻薬', '覚醒剤', '爆弾',
    ];

    private const REFUSALS = [
        'id' => 'Maaf, saya tidak bisa membantu dengan hal itu. Saya siap membantu soal ruang pelatihan, fasilitas, permintaan booking, atau menghubungkan Anda dengan tim venue.',
        'en' => 'Sorry, I cannot help with that. I am happy to help with training rooms, venue facilities, booking requests, or connecting you with the venue team.',
        'ja' => '申し訳ございませんが、そのご依頼にはお応えできません。研修ルーム、会場の設備、ご予約のリクエスト、スタッフへのご連絡でしたらお手伝いいたします。',
        'th' => 'ขออภัยค่ะ ดิฉันไม่สามารถช่วยเรื่องนั้นได้ แต่ยินดีช่วยเรื่องห้องฝึกอบรม สิ่งอำนวยความสะดวกของสถานที่ คำขอจองห้อง หรือประสานงานกับทีมงานของสถานที่ค่ะ',
        'zh' => '很抱歉，這件事我無法協助。若是培訓教室、場地設施、預約申請，或需要為您轉接場地團隊，我很樂意為您服務。',
    ];

    /**
     * Whether the text contains rude, sexual or illegal wording.
     */
    public function isOffensive(string $text): bool
    {
        $normalized = mb_strtolower($text);

        foreach (self::LATIN_PATTERNS as $pattern) {
            if (preg_match('/(?<![\p{L}\p{N}])'.$pattern.'(?![\p{L}\p{N}])/iu', $normalized) === 1) {
                return true;
            }
        }

        foreach (self::JAPANESE_TERMS as $term) {
            if (str_contains($text, $term)) {
                return true;
            }
        }

        return false;
    }

    private const INDONESIAN_WORDS = ['yang', 'dan', 'apa', 'ada', 'saya', 'aku', 'kamu', 'anda', 'bisa', 'untuk', 'tidak', 'ini', 'itu', 'dong', 'nggak', 'gak', 'berapa', 'mau', 'dengan', 'di', 'ke', 'dari', 'ruang', 'lu', 'gue'];

    private const ENGLISH_WORDS = ['the', 'and', 'what', 'is', 'are', 'you', 'your', 'can', 'do', 'does', 'i', 'my', 'me', 'have', 'with', 'for', 'this', 'that', 'how', 'much', 'please', 'tell', 'say', 'write'];

    /**
     * Best guess of the language a message is written in, so a fixed reply can
     * match the guest rather than the page. Falls back when it is unclear.
     */
    public function detectLocale(string $text, string $fallback): string
    {
        // Letters only: PCRE counts the shared CJK punctuation (。 、) as Hiragana/Katakana too,
        // which turned a Taiwanese question ending in 。 into Japanese.
        if (preg_match('/(?=\p{L})[\p{Hiragana}\p{Katakana}]/u', $text) === 1) {
            return 'ja';
        }

        if (preg_match('/\p{Thai}/u', $text) === 1) {
            return 'th';
        }

        if (preg_match('/\p{Han}/u', $text) === 1) {
            return 'zh';
        }

        $words = preg_split('/[^\p{L}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $indonesian = count(array_intersect($words, self::INDONESIAN_WORDS));
        $english = count(array_intersect($words, self::ENGLISH_WORDS));

        return match (true) {
            $indonesian > $english => 'id',
            $english > $indonesian => 'en',
            default => $fallback,
        };
    }

    /**
     * The fixed reply for a refused message, in the given language.
     */
    public function refusal(string $locale): string
    {
        return self::REFUSALS[$locale] ?? self::REFUSALS['en'];
    }
}
