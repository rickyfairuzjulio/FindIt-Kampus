<?php
$flash = getFlash();
if ($flash):
    $bgColor = 'bg-emerald-500';
    $textColor = 'text-white';
    $icon = '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';

    if ($flash['type'] === 'error') {
        $bgColor = 'bg-rose-500';
        $icon = '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
    } elseif ($flash['type'] === 'warning') {
        $bgColor = 'bg-amber-500';
        $icon = '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
    } elseif ($flash['type'] === 'info') {
        $bgColor = 'bg-blue-500';
        $icon = '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
    }
?>
<div id="flash-toast" class="fixed top-20 left-4 right-4 sm:left-auto sm:right-5 z-50 flex items-center justify-between sm:justify-start gap-3 <?= $bgColor ?> <?= $textColor ?> px-4 py-3 rounded-xl shadow-lg shadow-black/10 transition-all transform animate-bounce-in sm:max-w-md">
    <?= $icon ?>
    <div class="text-sm font-medium leading-tight">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
    <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white ml-2 text-lg font-bold leading-none">&times;</button>
</div>
<?php endif; ?>

