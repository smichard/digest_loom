{{-- Plain-text part of every account email. Child views escape with {{ }} as usual; the entities are decoded here, since a text part shows them literally --}}
{!! config('app.name') !!}

{!! html_entity_decode(trim($__env->yieldContent('content')), ENT_QUOTES | ENT_HTML5) !!}

--
{!! html_entity_decode(trim($__env->yieldContent('reason')), ENT_QUOTES | ENT_HTML5) !!}

{{ App\Mail\AccountMail::FOOTER_ADDRESS }}
© {{ date('Y') }} Digest Loom
