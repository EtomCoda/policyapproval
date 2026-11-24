<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FaqController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // Fetch all FAQs with their categories and creators
        $faqs = Faq::with(['category', 'creator'])->get();
        return response()->json($faqs,200);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //return 200
        return response()->json(['message' => ''], 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'question' => 'required|string',
            'response' => 'required|string',
        ]);

        $validated['created_by'] = Auth::id();

        $faq = Faq::create($validated);

        return response()->json($faq, 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Faq  $faq
     * @return \Illuminate\Http\Response
     */
    public function show($faqID)
    {
        //
        $faq = Faq::with(['category', 'creator'])->find($faqID);
        if (!$faq) {
            return response()->json(['message' => 'FAQ not found'], 404);
        }
        return response()->json($faq, 200);
    }

 public function getByCategoryId($categoryID)
    {
        //
        $faqs = Faq::with(['category', 'creator'])->where('category_id', $categoryID)->get();
        if ($faqs->isEmpty()) {
            return response()->json(['message' => 'No FAQs found for this category'], 404);
        }
        return response()->json($faqs, 200);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Faq  $faq
     * @return \Illuminate\Http\Response
     */
    public function edit($faqID)
    {
        //RETURN 200
        return response()->json(['message' => ''], 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Faq  $faq
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $faqID)
    {
        //
        $faq = Faq::find($faqID);
        if (!$faq) {
            return response()->json(['message' => 'FAQ not found'], 404);
        }
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'question' => 'required|string',
            'response' => 'required|string',
        ]);
        $validated['created_by'] = Auth::id();
        $faq->update($validated);
        return response()->json($faq, 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Faq  $faq
     * @return \Illuminate\Http\Response
     */
    public function destroy($faqID)
    {
        //
        $faq = Faq::find($faqID);
        if (!$faq) {
            return response()->json(['message' => 'FAQ not found'], 404);
        }
        $faq->delete();
        return response()->json(['message' => 'FAQ deleted successfully'], 200);
    }
}
