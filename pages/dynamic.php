<?php $metaTitle=$pg["seo_title"]?:$pg["title"]; require ROOT."/templates/frontend/header.php";
$plain=trim(preg_replace('/\s+/', ' ', strip_tags($pg["content"]??''))); $words=$plain!==''?str_word_count($plain):0; $mins=max(1,(int)ceil($words/200));
$pgContent = (string)($pg["content"]??'');
$_waNum = Database::setting('whatsapp','');
$_waDigits = preg_replace('/\D+/','', $_waNum !== '' ? $_waNum : Database::setting('phone',''));
if (str_starts_with($_waDigits, '0')) $_waDigits = '62' . substr($_waDigits, 1);
elseif (str_starts_with($_waDigits, '8')) $_waDigits = '62' . $_waDigits;
$_waText = rawurlencode('Salam Pramuka, saya ingin menghubungi '.Database::setting('school_name','Kwarcab Jepara').'.');
$_waHtml = $_waNum !== '' ? '<a href="https://wa.me/'.Helper::e($_waDigits).'?text='.$_waText.'" target="_blank" rel="noopener" style="color:#059669;font-weight:600;text-decoration:none"><i class="fab fa-whatsapp" style="margin-right:4px"></i>'.Helper::e($_waNum).'</a>' : '-';
$pgContent = strtr($pgContent, [
  '{{address}}'=>Helper::e(Database::setting('address','-')),
  '{{phone}}'=>Helper::e(Database::setting('phone','-')),
  '{{whatsapp}}'=>$_waHtml,
  '{{email}}'=>Helper::e(Database::setting('email','-')),
]);
$pgContent = Helper::contentHtml($pgContent);
?><div class="w-full px-4 md:px-8 py-10"><?php
$heroBadge='<i class="fa fa-file-lines text-white"></i>Halaman';
$heroTitle=$pg["title"];
$heroDesc=!empty($pg["seo_description"])?nl2br(Helper::e($pg["seo_description"])):'';
$heroCrumb='<a href="'.Helper::url().'" class="hover:text-white">Beranda</a> / '.Helper::e($pg["title"]);
$heroTheme='theme';
$heroStats=[];
require ROOT."/templates/frontend/page-hero.php"; ?>
<article class="page-modern mt-6 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-3xl p-6 md:p-10 lg:p-12 shadow-sm reveal">
  <div class="page-modern-body max-w-none text-slate-700 dark:text-slate-200 leading-relaxed text-[15px] md:text-base">
    <?= $pgContent ?>
  </div>
</article>
</div>
<style>
.page-modern-body :where(p){margin:0 0 1rem;line-height:1.85;color:#334155}
.dark .page-modern-body :where(p){color:#cbd5e1}
.page-modern-body :where(p:last-child){margin-bottom:0}
.page-modern-body :where(h2,.page-modern-body h3,.page-modern-body h4){font-weight:800;color:#0f172a;margin:1.5rem 0 .75rem;line-height:1.3}
.page-modern-body :where(h2,h3,h4){font-weight:800;color:#0f172a;margin:1.5rem 0 .75rem;line-height:1.3}
.dark .page-modern-body :where(h2,h3,h4){color:#f1f5f9}
.page-modern-body :where(h2){font-size:1.5rem}
.page-modern-body :where(h3){font-size:1.2rem}
.page-modern-body :where(ul){margin:.75rem 0 1rem 1.25rem;padding-left:1.5rem;list-style:disc outside}
.page-modern-body :where(ol){margin:.75rem 0 1rem 1.25rem;padding-left:1.5rem;list-style:decimal outside}
.page-modern-body :where(li){margin:.35rem 0;display:list-item}
.page-modern-body :where(a){color:#047857!important;font-weight:600;text-decoration:underline;text-underline-offset:3px}
.dark .page-modern-body :where(a){color:#34d399!important}
.page-modern-body :where(strong){color:#0f172a;font-weight:700}
.dark .page-modern-body :where(strong){color:#f8fafc}
.page-modern-body :where([class*="text-white"]) :where(p,strong,em,span,small,li,h1,h2,h3,h4){color:inherit}
.dark .page-modern-body :where([class*="text-white"]) :where(p,strong,em,span,small,li,h1,h2,h3,h4){color:inherit}
.page-modern-body :where(blockquote){border-left:4px solid var(--school-primary,#059669);padding:.75rem 1rem;margin:1rem 0;background:color-mix(in srgb,var(--school-primary,#059669),white 94%);border-radius:0 .75rem .75rem 0}
.page-modern-body :where(img){border-radius:1rem;max-width:100%;height:auto}
.page-modern-body :where(table:not([class*="border"])) {width:100%;border-collapse:collapse;margin:1rem 0}
.page-modern-body :where(table:not([class*="border"])) :where(td,th){border:1px solid #e2e8f0;padding:.6rem .75rem}
.page-modern-body :where(table) :where(td[style*="color"]){color:#334155!important}
.dark .page-modern-body :where(table) :where(td[style*="color"]){color:#cbd5e1!important}
.dark .page-modern-body :where(table) :where(tr,td,th)[style*="#f8fafc"]{background-color:transparent!important}
.page-modern-body .overflow-x-auto:has(>table),.page-modern-body div:has(> .overflow-x-auto > table){padding-left:1rem;padding-right:1rem;padding-bottom:1rem}
.page-modern-body .rounded-2xl > .overflow-x-auto:has(table){padding:1rem 1.25rem}
</style>
<?php require ROOT."/templates/frontend/footer.php"; ?>
