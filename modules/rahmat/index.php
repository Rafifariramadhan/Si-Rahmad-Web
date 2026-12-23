<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

$currentUser = requireLogin();
$pdo = getDB();

$stmt = $pdo->prepare('SELECT * FROM chat_messages WHERE user_id = ? ORDER BY id ASC LIMIT 60');
$stmt->execute([(int) $currentUser['id']]);
$messages = $stmt->fetchAll();

// Jika user belum punya pesan sama sekali, buat greeting awal
if (empty($messages)) {
    $greet = "Halo {$currentUser['nama']}! 👋 Saya Rahmat, asisten studio MMTC Radio 107.7 FM. Ada yang bisa saya bantu? Mau cek jadwal siaran ON-AIR atau ajukan peminjaman alat praktik siaran?";
    $pdo->prepare("INSERT INTO chat_messages (user_id, sender, message_text) VALUES (?, 'rahmat', ?)")->execute([(int) $currentUser['id'], $greet]);
    $stmt->execute([(int) $currentUser['id']]);
    $messages = $stmt->fetchAll();
}

$pageTitle = 'Rahmat AI Studio Chat — MMTC Radio';
$activeNav = 'rahmat';
$layoutMode = 'student';
$customHeader = 'rahmat';
include __DIR__ . '/../../includes/header.php';
?>

<div class="flex flex-col w-full text-inverse-on-surface">
    <!-- Grounding Sub-Bar -->
    <div class="px-margin pt-2 pb-space-sm">
        <div class="rounded-xl bg-surface-container-high/20 border border-white/[0.08] p-2.5 flex items-center justify-between gap-space-xs shadow-sm backdrop-blur-md">
            <div class="flex items-center gap-2 min-w-0">
                <span class="relative flex h-2 w-2 flex-shrink-0">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-400"></span>
                </span>
                <div class="flex flex-col min-w-0">
                    <span class="font-label-md text-label-md text-slate-200 truncate">Database Vault &amp; radio.mmtc.ac.id</span>
                    <span class="font-body-sm text-[10px] text-secondary-fixed-dim leading-none">Sinkronisasi: Real-time MySQL</span>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <div class="flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400">
                    <span class="material-symbols-outlined text-[12px] icon-filled">verified</span>
                    <span class="font-label-md text-[9px] uppercase tracking-wider font-semibold">Anti-Halusinasi</span>
                </div>
                <button type="button" onclick="resetChat()" title="Mulai ulang chat" class="w-7 h-7 rounded-full bg-white/5 hover:bg-white/10 text-secondary-fixed-dim hover:text-white flex items-center justify-center">
                    <span class="material-symbols-outlined text-[15px]">refresh</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Contextual Quick Action Prompts -->
    <div class="w-full overflow-x-auto no-scrollbar px-margin pb-space-md pt-space-xs">
        <div class="flex items-center gap-2 w-max">
            <button class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-container-high/30 border border-white/[0.08] hover:bg-surface-container-high/60 transition-all text-slate-200 shadow-sm"
                    onclick="insertPrompt('Pinjam 2 Mic Wireless besok jam 13:00-17:00 buat podcast')" type="button">
                <span class="text-[13px]">🎙️</span>
                <span class="font-label-md text-label-md">Pinjam 2 Mic Wireless besok sore</span>
            </button>
            <button class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-container-high/30 border border-white/[0.08] hover:bg-surface-container-high/60 transition-all text-slate-200 shadow-sm"
                    onclick="insertPrompt('Jadwal Siaran Hari Ini')" type="button">
                <span class="text-[13px]">📻</span>
                <span class="font-label-md text-label-md">Jadwal Siaran Hari Ini</span>
            </button>
            <button class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-container-high/30 border border-white/[0.08] hover:bg-surface-container-high/60 transition-all text-slate-200 shadow-sm"
                    onclick="insertPrompt('Cek Kuota Zoom H6')" type="button">
                <span class="text-[13px]">📋</span>
                <span class="font-label-md text-label-md">Cek Kuota Zoom H6</span>
            </button>
            <button class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-container-high/30 border border-white/[0.08] hover:bg-surface-container-high/60 transition-all text-slate-200 shadow-sm"
                    onclick="insertPrompt('Aturan Peminjaman Mahasiswa')" type="button">
                <span class="text-[13px]">💡</span>
                <span class="font-label-md text-label-md">Aturan Peminjaman Mahasiswa</span>
            </button>
        </div>
    </div>

    <!-- Chat Log Canvas -->
    <div class="flex flex-col gap-space-lg px-margin pb-32" id="chat-stream">
        <?php foreach ($messages as $m):
            $timeStr = date('H:i', strtotime($m['created_at'])) . ' WIB';
            if ($m['sender'] === 'user'):
        ?>
            <div class="flex items-end justify-end gap-2 self-end max-w-[88%]">
                <div class="flex flex-col items-end gap-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-label-md text-[10px] text-secondary-fixed-dim"><?= e($timeStr) ?></span>
                        <span class="font-title-sm text-body-sm font-semibold text-rose-300"><?= e(explode(' ', $currentUser['nama'])[0]) ?></span>
                    </div>
                    <div class="p-3.5 rounded-2xl rounded-tr-sm bg-gradient-to-br from-[#1e1c24] to-[#16151c] border border-white/[0.08] text-white shadow-md">
                        <p class="font-body-md text-body-md leading-relaxed whitespace-pre-line"><?= e($m['message_text']) ?></p>
                    </div>
                </div>
            </div>
        <?php else:
            $payload = !empty($m['booking_payload']) ? json_decode($m['booking_payload'], true) : null;
        ?>
            <div class="flex items-start gap-2.5 max-w-[96%] sm:max-w-[88%]">
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-600 via-indigo-600 to-rose-600 p-[1.5px] flex-shrink-0 shadow-[0_0_10px_rgba(6,182,212,0.35)]">
                    <div class="w-full h-full rounded-full bg-[#0d1424] flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px] text-cyan-300">neurology</span>
                    </div>
                </div>
                <div class="flex flex-col gap-2 min-w-0 w-full">
                    <div class="flex items-center gap-2">
                        <span class="font-title-sm text-body-sm font-semibold text-cyan-300">Rahmat</span>
                        <span class="font-label-md text-[10px] text-secondary-fixed-dim"><?= e($timeStr) ?></span>
                    </div>
                    <div class="p-3.5 rounded-2xl rounded-tl-sm bg-[#10141e] border border-white/[0.08] text-slate-200 shadow-md">
                        <p class="font-body-md text-body-md leading-relaxed whitespace-pre-line"><?= e($m['message_text']) ?></p>
                    </div>

                    <?php if ($payload):
                        $isConfirmed = (($payload['status'] ?? '') === 'confirmed');
                    ?>
                    <!-- Structured Interactive Booking Summary Card (FR-04) -->
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-b from-[#181216] via-[#101116] to-[#0a0b0e] border border-primary-container/35 shadow-xl p-4 flex flex-col gap-3.5">
                        <div class="absolute -top-16 -right-16 w-36 h-36 rounded-full bg-primary-container/20 blur-2xl pointer-events-none"></div>
                        <div class="flex items-center justify-between gap-2 pb-1">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-7 h-7 rounded-lg bg-primary-container/20 flex items-center justify-center flex-shrink-0 text-primary-container">
                                    <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
                                </div>
                                <span class="font-title-sm text-title-sm font-bold text-white tracking-tight truncate">Pengajuan Tiket Pinjam</span>
                            </div>
                            <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 flex-shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span class="font-label-md text-[10px] font-semibold">Stok: <?= (int) $payload['available_for_slot'] ?> Siap</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/[0.04]">
                            <div class="w-11 h-11 rounded-lg bg-white/[0.06] flex items-center justify-center flex-shrink-0 text-rose-300">
                                <span class="material-symbols-outlined text-[24px]">mic</span>
                            </div>
                            <div class="flex flex-col min-w-0">
                                <span class="font-title-sm text-body-md font-bold text-white truncate"><?= e($payload['equipment_name']) ?></span>
                                <span class="font-label-numeric text-body-sm text-slate-300">Kebutuhan: <strong class="text-rose-400"><?= (int) $payload['quantity'] ?> Unit</strong> (<?= e($payload['equipment_badge']) ?>)</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-left">
                            <div class="p-2.5 rounded-xl bg-white/[0.04] flex flex-col gap-0.5">
                                <span class="font-label-md text-[10px] text-secondary-fixed-dim uppercase tracking-wider">Jadwal Mulai</span>
                                <span class="font-title-sm text-body-sm text-slate-100 font-semibold"><?= e($payload['date_label']) ?></span>
                                <span class="font-label-numeric text-[11px] text-cyan-300"><?= e($payload['start_time']) ?> WIB</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-white/[0.04] flex flex-col gap-0.5">
                                <span class="font-label-md text-[10px] text-secondary-fixed-dim uppercase tracking-wider">Jadwal Selesai</span>
                                <span class="font-title-sm text-body-sm text-slate-100 font-semibold"><?= e($payload['date_label']) ?></span>
                                <span class="font-label-numeric text-[11px] text-rose-300"><?= e($payload['end_time']) ?> WIB (<?= (int) $payload['duration_hours'] ?> Jam)</span>
                            </div>
                        </div>

                        <div class="p-2.5 rounded-xl bg-white/[0.04] flex flex-col gap-1.5">
                            <div class="flex items-center justify-between text-secondary-fixed-dim">
                                <span class="font-label-md text-[10px] uppercase tracking-wide">Keperluan Praktik</span>
                                <span class="font-label-md text-[10px] text-slate-400"><?= e($payload['purpose']) ?></span>
                            </div>
                            <p class="font-body-sm text-body-sm text-slate-200"><?= e($payload['notes']) ?></p>
                            <div class="pt-1 flex items-center justify-between">
                                <span class="font-label-md text-[11px] text-secondary-fixed-dim">Peminjam:</span>
                                <span class="font-label-numeric text-[11px] text-slate-300 font-medium"><?= e($currentUser['nama']) ?> • <?= e($currentUser['nim'] ?: $currentUser['username']) ?></span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2 pt-1">
                            <?php if ($isConfirmed): ?>
                                <a href="<?= e(url('modules/loans/index.php')) ?>"
                                   class="w-full min-h-[44px] px-4 rounded-xl bg-emerald-600 text-white font-label-lg text-label-lg font-bold flex items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                    <span>Tiket Diajukan! (#<?= e($payload['ticket_code']) ?>)</span>
                                </a>
                            <?php else: ?>
                                <button type="button" onclick="confirmBookingCard(<?= (int) $m['id'] ?>, this)"
                                        class="w-full min-h-[46px] px-4 rounded-xl bg-primary-container hover:bg-rose-600 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-[0_0_18px_rgba(225,29,72,0.4)] text-on-primary font-label-lg text-label-lg font-bold">
                                    <span>Ya, Konfirmasi &amp; Ajukan Tiket</span>
                                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                                </button>
                                <button type="button" onclick="modifyBookingPrompt()"
                                        class="w-full min-h-[38px] px-3 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] text-slate-300 font-label-md text-label-md transition-colors">
                                    Ubah Parameter / Jadwal
                                </button>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center gap-1.5 text-secondary-fixed-dim">
                            <span class="material-symbols-outlined text-[13px] text-amber-400">info</span>
                            <span class="font-body-sm text-[10px]">Otomatis tersimpan ke antrean approval Divisi Teknik (Status: Pending).</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; endforeach; ?>
    </div>
</div>

<!-- Bottom Input Bar (Fixed above bottom navigation) -->
<div class="fixed bottom-16 left-0 right-0 z-40 bg-[#090a0f]/95 backdrop-blur-xl px-margin py-2.5 shadow-[0_-4px_20px_rgba(0,0,0,0.7)] border-t border-white/[0.06]">
    <form id="rahmatChatForm" class="flex items-center gap-2 max-w-3xl mx-auto" onsubmit="event.preventDefault(); sendChatMessage();">
        <div class="relative flex-1 flex items-center">
            <input class="w-full h-11 pl-4 pr-10 rounded-full bg-[#141722] border border-white/10 text-white placeholder-slate-400 font-body-md text-body-md focus:outline-none focus:border-cyan-400/50 transition-colors"
                   id="chat-input" placeholder='Tanya jadwal atau ketik "Pinjam Zoom H6 besok..."' type="text"/>
            <button class="absolute right-2.5 w-7 h-7 rounded-full flex items-center justify-center text-cyan-400 hover:text-cyan-200 transition-colors" onclick="toggleVoiceInput()" title="Input Suara" type="button">
                <span class="material-symbols-outlined text-[18px]">mic</span>
            </button>
        </div>
        <button class="w-11 h-11 rounded-full bg-primary-container hover:bg-rose-600 active:scale-95 transition-all flex items-center justify-center text-white shadow-[0_0_12px_rgba(225,29,72,0.4)] flex-shrink-0" id="chat-submit-btn" type="submit" aria-label="Kirim pesan">
            <span class="material-symbols-outlined text-[20px]">send</span>
        </button>
    </form>
</div>

<!-- Modal Panduan Format Pinjam -->
<div id="panduanPinjamModal" class="fixed inset-0 z-50 hidden opacity-0 pointer-events-none bg-black/80 backdrop-blur-sm items-center justify-center p-4 transition-opacity">
    <div class="w-full max-w-md rounded-2xl bg-[#111622] border border-cyan-500/30 p-5 shadow-2xl flex flex-col gap-3">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <span class="material-symbols-outlined text-cyan-400">auto_stories</span>
                <span>Panduan Format Chat Rahmat AI</span>
            </h3>
            <button type="button" onclick="SiRahmat.closeModal('panduanPinjamModal')" class="w-8 h-8 rounded-full bg-white/10 text-white flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>
        <div class="text-xs text-slate-300 space-y-2 leading-relaxed">
            <p>Untuk mengajukan peminjaman cepat melalui Rahmat AI, sertakan 5 info utama:</p>
            <div class="p-3 rounded-xl bg-white/[0.04] border border-white/10 font-mono text-[11px] text-cyan-200">
                "Pinjam [Jumlah] [Nama Alat] [Tanggal/Besok] jam [Mulai-Selesai] buat [Keperluan]"
            </div>
            <p class="text-slate-400">Contoh siap pakai:</p>
            <ul class="list-disc pl-4 space-y-1 text-slate-200">
                <li>Pinjam 2 Mic Wireless besok jam 13:00-17:00 buat podcast</li>
                <li>Pinjam 1 Zoom H6 hari ini jam 14:00-18:00 buat liputan kampus</li>
                <li>Jadwal siaran hari Jumat / Senin</li>
                <li>Cek kuota Rodecaster Pro II</li>
            </ul>
        </div>
        <button type="button" onclick="SiRahmat.closeModal('panduanPinjamModal')" class="w-full py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-bold">
            Mengerti
        </button>
    </div>
</div>

<?php
$apiUrl = url('modules/rahmat/api.php');
$loansUrl = url('modules/loans/index.php');
$csrf = csrfToken();
$userFirst = explode(' ', $currentUser['nama'])[0];
$userFull = $currentUser['nama'];
$userNim = $currentUser['nim'] ?: $currentUser['username'];

$extraScripts = <<<HTML
<script>
const RAHMAT_API = '{$apiUrl}';
const LOANS_URL = '{$loansUrl}';
const CSRF_TOKEN = '{$csrf}';
const USER_FIRST = '{$userFirst}';
const USER_FULL = '{$userFull}';
const USER_NIM = '{$userNim}';

function escHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function insertPrompt(text) {
    const inp = document.getElementById('chat-input');
    if (inp) {
        inp.value = text;
        inp.focus();
    }
}

function modifyBookingPrompt() {
    insertPrompt('Ubah jam peminjaman jadi 14:00 - 18:00');
}

function sendChatMessage() {
    const inp = document.getElementById('chat-input');
    const btn = document.getElementById('chat-submit-btn');
    const stream = document.getElementById('chat-stream');
    const msg = inp.value.trim();
    if (!msg) return;

    inp.value = '';
    btn.disabled = true;

    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'send');
    fd.append('message', msg);

    fetch(RAHMAT_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            if (!res.ok) {
                SiRahmat.showToast(res.message || 'Gagal mengirim pesan', 'error');
                return;
            }
            const uDiv = document.createElement('div');
            uDiv.className = 'flex items-end justify-end gap-2 self-end max-w-[88%]';
            uDiv.innerHTML = `
                <div class="flex flex-col items-end gap-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-label-md text-[10px] text-secondary-fixed-dim">\${escHtml(res.user_message.time)}</span>
                        <span class="font-title-sm text-body-sm font-semibold text-rose-300">\${escHtml(USER_FIRST)}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl rounded-tr-sm bg-gradient-to-br from-[#1e1c24] to-[#16151c] border border-white/[0.08] text-white shadow-md">
                        <p class="font-body-md text-body-md leading-relaxed whitespace-pre-line">\${escHtml(res.user_message.text)}</p>
                    </div>
                </div>`;
            stream.appendChild(uDiv);

            const rm = res.rahmat_message;
            const bDiv = document.createElement('div');
            bDiv.className = 'flex items-start gap-2.5 max-w-[96%] sm:max-w-[88%]';
            let cardHtml = '';
            if (rm.payload) {
                const p = rm.payload;
                cardHtml = `
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-b from-[#181216] via-[#101116] to-[#0a0b0e] border border-primary-container/35 shadow-xl p-4 flex flex-col gap-3.5">
                    <div class="flex items-center justify-between gap-2 pb-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-primary-container/20 flex items-center justify-center flex-shrink-0 text-primary-container">
                                <span class="material-symbols-outlined text-[18px]">confirmation_number</span>
                            </div>
                            <span class="font-title-sm text-title-sm font-bold text-white tracking-tight truncate">Pengajuan Tiket Pinjam</span>
                        </div>
                        <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 flex-shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="font-label-md text-[10px] font-semibold">Stok: \${p.available_for_slot} Siap</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/[0.04]">
                        <div class="w-11 h-11 rounded-lg bg-white/[0.06] flex items-center justify-center flex-shrink-0 text-rose-300">
                            <span class="material-symbols-outlined text-[24px]">mic</span>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <span class="font-title-sm text-body-md font-bold text-white truncate">\${escHtml(p.equipment_name)}</span>
                            <span class="font-label-numeric text-body-sm text-slate-300">Kebutuhan: <strong class="text-rose-400">\${p.quantity} Unit</strong> (\${escHtml(p.equipment_badge)})</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-left">
                        <div class="p-2.5 rounded-xl bg-white/[0.04] flex flex-col gap-0.5">
                            <span class="font-label-md text-[10px] text-secondary-fixed-dim uppercase tracking-wider">Jadwal Mulai</span>
                            <span class="font-title-sm text-body-sm text-slate-100 font-semibold">\${escHtml(p.date_label)}</span>
                            <span class="font-label-numeric text-[11px] text-cyan-300">\${escHtml(p.start_time)} WIB</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/[0.04] flex flex-col gap-0.5">
                            <span class="font-label-md text-[10px] text-secondary-fixed-dim uppercase tracking-wider">Jadwal Selesai</span>
                            <span class="font-title-sm text-body-sm text-slate-100 font-semibold">\${escHtml(p.date_label)}</span>
                            <span class="font-label-numeric text-[11px] text-rose-300">\${escHtml(p.end_time)} WIB (\${p.duration_hours} Jam)</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white/[0.04] flex flex-col gap-1.5">
                        <div class="flex items-center justify-between text-secondary-fixed-dim">
                            <span class="font-label-md text-[10px] uppercase tracking-wide">Keperluan Praktik</span>
                            <span class="font-label-md text-[10px] text-slate-400">\${escHtml(p.purpose)}</span>
                        </div>
                        <p class="font-body-sm text-body-sm text-slate-200">\${escHtml(p.notes)}</p>
                        <div class="pt-1 flex items-center justify-between">
                            <span class="font-label-md text-[11px] text-secondary-fixed-dim">Peminjam:</span>
                            <span class="font-label-numeric text-[11px] text-slate-300 font-medium">\${escHtml(USER_FULL)} • \${escHtml(USER_NIM)}</span>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2 pt-1">
                        <button type="button" onclick="confirmBookingCard(\${rm.id}, this)" class="w-full min-h-[46px] px-4 rounded-xl bg-primary-container hover:bg-rose-600 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-[0_0_18px_rgba(225,29,72,0.4)] text-on-primary font-label-lg text-label-lg font-bold">
                            <span>Ya, Konfirmasi &amp; Ajukan Tiket</span>
                            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                        </button>
                        <button type="button" onclick="modifyBookingPrompt()" class="w-full min-h-[38px] px-3 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] text-slate-300 font-label-md text-label-md transition-colors">
                            Ubah Parameter / Jadwal
                        </button>
                    </div>
                </div>`;
            }

            bDiv.innerHTML = `
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-cyan-600 via-indigo-600 to-rose-600 p-[1.5px] flex-shrink-0 shadow-[0_0_10px_rgba(6,182,212,0.35)]">
                    <div class="w-full h-full rounded-full bg-[#0d1424] flex items-center justify-center">
                        <span class="material-symbols-outlined text-[16px] text-cyan-300">neurology</span>
                    </div>
                </div>
                <div class="flex flex-col gap-2 min-w-0 w-full">
                    <div class="flex items-center gap-2">
                        <span class="font-title-sm text-body-sm font-semibold text-cyan-300">Rahmat</span>
                        <span class="font-label-md text-[10px] text-secondary-fixed-dim">\${escHtml(rm.time)}</span>
                    </div>
                    <div class="p-3.5 rounded-2xl rounded-tl-sm bg-[#10141e] border border-white/[0.08] text-slate-200 shadow-md">
                        <p class="font-body-md text-body-md leading-relaxed whitespace-pre-line">\${escHtml(rm.text)}</p>
                    </div>
                    \${cardHtml}
                </div>`;
            stream.appendChild(bDiv);
            window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
        })
        .catch(() => {
            btn.disabled = false;
            SiRahmat.showToast('Koneksi gagal saat menghubungi Rahmat AI.', 'error');
        });
}

function confirmBookingCard(messageId, btnEl) {
    btnEl.disabled = true;
    btnEl.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span><span>Menyimpan Tiket...</span>';

    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'confirm');
    fd.append('message_id', messageId);

    fetch(RAHMAT_API, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (!res.ok) {
                btnEl.disabled = false;
                btnEl.innerHTML = '<span>Ya, Konfirmasi &amp; Ajukan Tiket</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span>';
                SiRahmat.showToast(res.message || 'Gagal mengajukan tiket.', 'error');
                return;
            }
            const link = document.createElement('a');
            link.href = LOANS_URL;
            link.className = 'w-full min-h-[44px] px-4 rounded-xl bg-emerald-600 text-white font-label-lg text-label-lg font-bold flex items-center justify-center gap-2';
            link.innerHTML = '<span class="material-symbols-outlined text-[18px]">check_circle</span><span>Tiket Diajukan! (#' + escHtml(res.ticket_code) + ')</span>';
            btnEl.replaceWith(link);
            SiRahmat.showToast(res.message, 'success');
        })
        .catch(() => {
            btnEl.disabled = false;
            SiRahmat.showToast('Terjadi gangguan jaringan.', 'error');
        });
}

function resetChat() {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('action', 'clear');
    fetch(RAHMAT_API, { method: 'POST', body: fd }).then(() => window.location.reload());
}

function toggleVoiceInput() {
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    const inp = document.getElementById('chat-input');
    if (!SpeechRec) {
        SiRahmat.showToast('Input suara browser tidak didukung; ketik langsung pesan Anda.', 'warning');
        if (inp) inp.focus();
        return;
    }
    const rec = new SpeechRec();
    rec.lang = 'id-ID';
    inp.placeholder = 'Mendengarkan suara Anda...';
    rec.onresult = (e) => {
        inp.value = e.results[0][0].transcript;
        inp.placeholder = 'Tanya jadwal atau ketik "Pinjam Zoom H6 besok..."';
    };
    rec.onerror = () => { inp.placeholder = 'Tanya jadwal atau ketik "Pinjam Zoom H6 besok..."'; };
    rec.start();
}
</script>
HTML;
include __DIR__ . '/../../includes/footer.php';
?>

