<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

/** Ubah artikel. Slug tidak ikut diubah (URL Publik dan SEO tetap). */
final class UpdateArticleRequest extends ArticleFormRequest {}
