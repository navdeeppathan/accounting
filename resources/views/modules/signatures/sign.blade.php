@extends('layouts.guest')

@section('title', 'Electronic Signature')

@section('content')
<div class="space-y-5">
    <div class="border-b border-slate-200 pb-3">
        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $sig->status === 'signed' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
            {{ ucfirst($sig->status) }}
        </span>
        <h2 class="mt-2 text-lg font-semibold text-ledger-navy">
            {{ $sig->proposal?->title ?? ($sig->document?->title ?? 'Client Agreement') }}
        </h2>
        <p class="text-xs text-slate-500">Prepared for {{ $sig->client?->company_name }} ({{ $sig->signer_name }})</p>
    </div>

    @if(session('success'))
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
            {{ session('success') }}
        </div>
    @endif

    @if($sig->proposal)
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 prose max-w-none max-h-56 overflow-y-auto">
            {!! $sig->proposal->rendered_html !!}
        </div>
    @endif

    @if($sig->status === 'signed')
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-1">
            <p class="font-semibold">Signed &amp; Sealed</p>
            <p>Signed at: <span class="font-mono">{{ $sig->signed_at?->format('d M Y H:i:s') }}</span></p>
            <p>Signer IP: <span class="font-mono">{{ $sig->signer_ip }}</span></p>
        </div>
    @else
        <form method="POST" action="{{ route('signatures.submit', $sig->token) }}"
              x-data="{
                  drawing: false,
                  hasDrawn: false,
                  init() {
                      const canvas = this.$refs.pad;
                      const ctx = canvas.getContext('2d');
                      ctx.strokeStyle = '#0F2942';
                      ctx.lineWidth = 2;
                      ctx.lineCap = 'round';
                      const getPos = (e) => {
                          const r = canvas.getBoundingClientRect();
                          const t = e.touches ? e.touches[0] : e;
                          return { x: t.clientX - r.left, y: t.clientY - r.top };
                      };
                      const start = (e) => { this.drawing = true; this.hasDrawn = true; const p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); };
                      const move = (e) => { if (!this.drawing) return; e.preventDefault(); const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); };
                      const end = () => { if (this.drawing) { this.drawing = false; this.$refs.sigInput.value = canvas.toDataURL('image/png'); } };
                      canvas.addEventListener('mousedown', start);
                      canvas.addEventListener('mousemove', move);
                      window.addEventListener('mouseup', end);
                      canvas.addEventListener('touchstart', start);
                      canvas.addEventListener('touchmove', move);
                      canvas.addEventListener('touchend', end);
                  },
                  clearPad() {
                      const c = this.$refs.pad;
                      c.getContext('2d').clearRect(0, 0, c.width, c.height);
                      this.$refs.sigInput.value = '';
                      this.hasDrawn = false;
                  }
              }"
              class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Full Name (Typed Signature) *</label>
                <input type="text" name="typed_name" required value="{{ $sig->signer_name }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-slate-700">Draw Signature (finger or mouse)</label>
                    <button type="button" @click="clearPad()" class="text-xs text-slate-500 hover:underline">Clear</button>
                </div>
                <canvas x-ref="pad" width="360" height="110" class="w-full h-28 bg-slate-50 border border-dashed border-slate-300 rounded-lg cursor-crosshair"></canvas>
                <input type="hidden" name="signature_data" x-ref="sigInput">
            </div>

            <label class="flex items-start gap-2 text-xs text-slate-600">
                <input type="checkbox" name="agreed" value="1" required class="mt-0.5 rounded border-slate-300 text-ledger-cobalt">
                <span>I confirm I am authorised to sign for <strong>{{ $sig->client?->company_name }}</strong> and agree to record my timestamp &amp; IP address.</span>
            </label>

            <button type="submit" class="w-full py-2.5 rounded-lg bg-ledger-cobalt hover:bg-ledger-cobalt-hover text-white text-sm font-semibold shadow-sm">
                Sign &amp; Accept Document
            </button>
        </form>
    @endif
</div>
@endsection
