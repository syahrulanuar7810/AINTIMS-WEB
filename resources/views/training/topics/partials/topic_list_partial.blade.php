<div class="sap-list-panel flex-grow-1 hg03-list-wrapper">
    @forelse($topics as $topic)
        @php
            $getStr = function($v) {
                if (is_array($v)) $v = reset($v);
                return trim((string)($v ?? ''));
            };
            $tNo = $getStr($topic->TopicNo ?? '');
            $oNo = $getStr($topic->OJTCodeNo ?? '');
            $tTitle = $getStr($topic->Topic ?? '');
            $dCodeVal = $getStr($topic->DeptCode ?? '');
            $sCodeVal = $getStr($topic->SectCode ?? '');
        @endphp
        <div class="sap-list-item {{ $loop->first ? 'active-default' : '' }}" data-topic-no="{{ $tNo }}" onclick="selectListItem(this, '{{ $tNo }}', '{{ $oNo }}')">

            <div class="d-flex align-items-center mb-1 text-nowrap" style="flex-wrap: wrap;">
                <span class="sap-card-topic-code" style="font-size:11.5px; font-weight:800;">TR No: {{ $tNo }}</span>
                <span class="thick-v-divider" style="display: inline-block; width: 3px; height: 12px; background-color: #94a3b8; margin: 0 5px; border-radius: 1.5px; vertical-align: middle;"></span>
                <span class="sap-card-ojt-code" style="font-size:11.5px; font-weight:800; color: #dc2626;">
                    @php
                        if (!empty($oNo)) {
                            $ojtDisp = \Illuminate\Support\Str::startsWith(strtoupper($oNo), 'OJT') ? $oNo : 'OJT-' . $oNo;
                        } else {
                            $ojtDisp = 'OJT-N/A';
                        }
                    @endphp
                    {{ $ojtDisp }}
                </span>
            </div>
            <div class="sap-list-sub font-weight-bold text-dark text-truncate" style="font-size: 11.5px; line-height: 1.3; margin-top: 2px;" title="{{ $tTitle }}">{{ $tTitle }}</div>
            <div class="topic-meta d-flex align-items-center mt-1 flex-wrap" style="gap: 3px; font-size:10px;">
                @if(!empty($dCodeVal))
                    <span class="sap-pill-dept" style="background:#e2e8f0; color:#0f172a; padding: 1px 5px; border-radius: 3px; font-weight: 700;">D: {{ $dCodeVal }}</span>
                    @if(!empty($sCodeVal))
                        <span class="sap-pill-sect" style="background:#cbd5e1; color:#1e293b; padding: 1px 5px; border-radius: 3px; font-weight: 700;">S: {{ $sCodeVal }}</span>
                    @endif
                @endif

                {{-- Lencana Kaedah Penilaian --}}
                @php
                    $methods = [];

                    $hasOjt = (isset($topic->Eva_OJob) && in_array($getStr($topic->Eva_OJob), ['1', 'Y'])) 
                        || (isset($ojtTopicSet) && isset($ojtTopicSet[$tNo])) 
                        || (!empty($oNo) && isset($ojtTopicSet) && isset($ojtTopicSet[$oNo]));

                    $hasQuiz = (isset($topic->Eva_Paper) && in_array($getStr($topic->Eva_Paper), ['1', 'Y'])) 
                        || (isset($quizTopicSet) && isset($quizTopicSet[$tNo])) 
                        || (!empty($oNo) && isset($quizTopicSet) && isset($quizTopicSet[$oNo]));

                    $hasPractical = (isset($topic->Eva_Practical) && in_array($getStr($topic->Eva_Practical), ['1', 'Y']))
                        || (isset($practicalTopicSet) && isset($practicalTopicSet[$tNo]))
                        || (!empty($oNo) && isset($practicalTopicSet) && isset($practicalTopicSet[$oNo]));
                    $hasProject   = (isset($topic->Eva_NR) && in_array($getStr($topic->Eva_NR), ['1', 'Y']));

                    if ($hasOjt) {
                        $methods[] = ['label' => 'OJT', 'class' => 'badge-forest-green'];
                    }
                    if ($hasQuiz) {
                        $methods[] = ['label' => 'Quiz', 'class' => 'badge-forest-green'];
                    }
                    if ($hasPractical) {
                        $methods[] = ['label' => 'Prac', 'class' => 'badge-forest-green'];
                    }
                    if ($hasProject) {
                        $methods[] = ['label' => 'Proj', 'class' => 'badge-forest-green'];
                    }

                    if (empty($methods)) {
                        $methods[] = ['label' => 'None', 'class' => 'bg-secondary text-white'];
                    }
                @endphp
                @foreach($methods as $m)
                    <span class="badge {{ $m['class'] }} font-weight-bold px-1 py-0.5" style="font-size: 8px; border-radius: 3px; text-transform: uppercase;">{{ $m['label'] }}</span>
                @endforeach
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-4 small">No training topics found.</div>
    @endforelse
</div>
<div class="px-3 py-2 text-center flex-shrink-0 d-flex align-items-center justify-content-between hg03-card-footer" style="font-size: 11px; background: #f8fafc; border-top: 1.5px solid #cbd5e1; height: 50px; min-height: 50px; box-sizing: border-box;">
    <span class="text-secondary font-weight-bold" style="font-size: 11px;">
        <i class="bi bi-card-checklist mr-1 text-primary"></i> Free Scroll Directory
    </span>
    <span class="badge badge-primary px-2.5 py-1 font-monospace" style="font-size: 11.5px; font-weight: 800;">
        {{ count($topics) }} TOPICS
    </span>
</div>
