<div class="max-w-none p-4 prose lg:prose-xl prose-primary dark:prose-invert">
    {!!
        (new \Illuminate\Support\HtmlString(
            str(is_string($data['content'] ?? null) ? strip_tags($data['content']) : '')
                ->markdown()
        ))
        ->toHtml()
     !!}
</div>
