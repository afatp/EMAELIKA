<?php
const RICH_PREFIX = 'EMA-DOC-1:';

function document_ops(string $value): ?array {
    if (!str_starts_with($value, RICH_PREFIX)) return null;
    $ops = json_decode(substr($value, strlen(RICH_PREFIX)), true, 8);
    if (!is_array($ops) || !$ops || count($ops)>20000) return null;
    foreach ($ops as $op) {
        if (!is_array($op) || !is_string($op['insert'] ?? null) ||
            !is_array($op['attributes'] ?? []) || isset($op['delete']) || isset($op['retain'])) return null;
    }
    return $ops;
}

function document_text(string $value): string {
    $ops = document_ops($value);
    return $ops ? implode('',array_column($ops,'insert')) : $value;
}

// Render only known Delta formats. Text and link targets are never raw markup.
function document_html(string $value): string {
    $ops = document_ops($value);
    if (!$ops) return e($value);
    $html = $line = $list = '';
    foreach ($ops as $op) {
        $a = $op['attributes'] ?? [];
        foreach (explode("\n",$op['insert']) as $n=>$part) {
            if ($n) {
                $next = match ($a['list'] ?? '') {'ordered'=>'ol','bullet'=>'ul',default=>''};
                if ($list !== $next) {
                    if ($list) $html .= "</$list>";
                    if ($next) $html .= "<$next>";
                    $list = $next;
                }
                $tag = $list ? 'li' : match ($a['header'] ?? 0) {
                    2=>'h2',3=>'h3',default=>!empty($a['blockquote'])?'blockquote':'p'
                };
                $align = in_array($a['align'] ?? '', ['center','right','justify'],true) ? $a['align'] : 'left';
                $html .= "<$tag style=\"text-align:$align\">".($line===''?'<br>':$line)."</$tag>";
                $line = '';
            }
            if ($part==='') continue;
            $s = e($part);
            foreach (['bold'=>'strong','italic'=>'em','underline'=>'u','strike'=>'s'] as $key=>$tag)
                if (!empty($a[$key])) $s = "<$tag>$s</$tag>";
            foreach (['color'=>'color','background'=>'background-color'] as $key=>$prop) {
                $color = $a[$key] ?? '';
                if (is_string($color) && preg_match('/^#[a-f0-9]{6}$/iD',$color))
                    $s = "<span style=\"$prop:$color\">$s</span>";
            }
            if (in_array($a['size'] ?? '',['small','large','huge'],true))
                $s = '<span class="ql-size-'.$a['size'].'">'.$s.'</span>';
            $url = $a['link'] ?? '';
            if (is_string($url) && preg_match('~^https?://~i',$url) && filter_var($url,FILTER_VALIDATE_URL))
                $s = '<a href="'.e($url).'">'.$s.'</a>';
            $line .= $s;
        }
    }
    return $html.($list?"</$list>":'').$line;
}
