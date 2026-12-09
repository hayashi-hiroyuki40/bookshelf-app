<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexBookRequest;
use App\Http\Requests\Api\V1\StoreBookRequest;
use App\Http\Requests\Api\V1\UpdateBookRequest;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    /**
     * 書籍一覧を取得する。
     *
     * @param  IndexBookRequest  $request  検索・絞り込み・ページネーション条件を含むリクエスト
     * @return AnonymousResourceCollection 書籍一覧リソースコレクション
     */
    public function index(IndexBookRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $perPage = $request->perPage(20);

        $books = Book::query()
            ->with('genres')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->when(filled($validated['keyword'] ?? null), function ($query) use ($validated) {
                $keyword = $validated['keyword'];
                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where('title', 'like', "%{$keyword}%")
                        ->orWhere('author', 'like', "%{$keyword}%");
                });
            })
            ->when(filled($validated['genre_id'] ?? null), function ($query) use ($validated) {
                $query->whereHas('genres', function ($subQuery) use ($validated) {
                    $subQuery->where('genres.id', $validated['genre_id']);
                });
            })
            ->latest()
            ->paginate($perPage);

        return BookResource::collection($books);
    }

    /**
     * 指定IDの書籍詳細を取得する。
     *
     * @param  Book  $book  ルートモデルバインディングで取得された書籍モデル
     * @return BookResource 書籍詳細リソース
     */
    public function show(Book $book): BookResource
    {
        $book->load(['genres', 'reviews.user']);

        $book->loadCount('reviews');
        $book->loadAvg('reviews', 'rating');

        return new BookResource($book);
    }

    /**
     * 書籍を新規登録する。
     *
     * @param  StoreBookRequest  $request  バリデーション済みの書籍登録リクエスト
     * @return JsonResponse 201 Created の書籍リソースレスポンス
     */
    public function store(StoreBookRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $book = DB::transaction(function () use ($validated): Book {
            $userId = $validated['user_id'] ?? 1;
            $book = Book::create([
                'user_id' => $userId,
                'title' => $validated['title'],
                'author' => $validated['author'],
                'isbn' => $validated['isbn'],
                'published_date' => $validated['published_date'],
                'description' => $validated['description'] ?? null,
                'image_url' => $validated['image_url'] ?? null,
            ]);

            $book->genres()->sync($validated['genres']);

            return $book;
        });

        $book->load(['genres', 'reviews.user']);
        $book->loadCount('reviews');
        $book->loadAvg('reviews', 'rating');

        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * 指定IDの書籍を更新する。
     *
     * @param  UpdateBookRequest  $request  バリデーション済みの書籍更新リクエスト
     * @param  Book  $book  ルートモデルバインディングで取得された書籍モデル
     * @return BookResource 更新後の書籍リソース
     */
    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $validated = $request->validated();

        DB::transaction(function () use ($book, $validated): void {
            $attributes = [
                'title' => $validated['title'],
                'author' => $validated['author'],
                'isbn' => $validated['isbn'],
                'published_date' => $validated['published_date'],
                'description' => $validated['description'] ?? null,
                'image_url' => $validated['image_url'] ?? null,
            ];

            if (array_key_exists('user_id', $validated) && $validated['user_id'] !== null) {
                $attributes['user_id'] = $validated['user_id'];
            }

            $book->update($attributes);

            $book->genres()->sync($validated['genres']);
        });

        $book->load(['genres', 'reviews.user']);
        $book->loadCount('reviews');
        $book->loadAvg('reviews', 'rating');

        return new BookResource($book);
    }

    /**
     * 指定IDの書籍を削除する。
     *
     * @param  Book  $book  ルートモデルバインディングで取得された書籍モデル
     * @return Response 204 No Content レスポンス
     */
    public function destroy(Book $book): Response
    {
        $book->delete();

        return response()->noContent();
    }
}
