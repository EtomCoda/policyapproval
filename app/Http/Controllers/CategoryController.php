<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    /**
     * @OA\Get(
     *     path="/api/departments",
     *     tags={"Departments"},
     *     summary="Get list of departments",
     *     description="Returns all departments",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */

    /**
     * @OA\Get(
     *     path="/api/categories",
     *     tags={"Categories"}, 
     *  
     *    summary="Get list of categories",
     *   description="Returns all categories",
     *    @OA\Response(
     *        response=200,
     *      description="Successful operation"
     *   )
     *  )
     */
    /**
     * @OA\Get(
     *     path="/api/categories/{id}",
     *     tags={"Categories"},
     *     summary="Get a category by ID",
     *     description="Returns a single category",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID of the category to fetch",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     ),
     * )
     */                                

    public function index()
    {
        //
        $categories = Category::with(['department', 'parentCategory', 'creator', 'subcategories', 'users'])->get();
        return response()->json($categories);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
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
            'department_id' => 'required|exists:departments,id',
            'parent_category_id' => 'nullable|exists:categories,id',
            'category_name' => 'required|string|max:255',
            'category_description' => 'nullable|string',
        	'icon' => 'nullable|string',
            'user_ids' => 'sometimes|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $userIds = $validated['user_ids'] ?? null;
        unset($validated['user_ids']);

        $validated['created_by'] = auth()->id();

        $category = Category::create($validated);

        if ($userIds !== null) {
            $category->users()->sync($userIds);
        }

        return response()->json([
            'message' => 'Category created successfully',
            'category' => $category->load('users'),
        ], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
        $category = Category::with(['department', 'parentCategory', 'creator', 'subcategories', 'users'])->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        return response()->json($category);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    /* public function edit($id)
    {
        //
    } */

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
        $category = Category::find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'parent_category_id' => 'nullable|exists:categories,id',
            'category_name' => 'required|string|max:255',
            'category_description' => 'nullable|string',
        	'icon' => 'nullable|string',
            'user_ids' => 'sometimes|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);

        $userIds = array_key_exists('user_ids', $validated) ? $validated['user_ids'] : null;
        unset($validated['user_ids']);

        $category->update($validated);

        if ($userIds !== null) {
            $category->users()->sync($userIds);
        }

        return response()->json([
            'message' => 'Category updated successfully',
            'category' => $category->load('users'),
        ]);
    }

    public function getByDepartmentId($departmentId)
    {
        // Fetch categories where department_id matches the given ID
        //$categories = Category::where('department_id', $departmentId)->get();
    	$categories = Category::where('department_id', $departmentId)->where('parent_category_id', 0)->get();

        if ($categories->isEmpty()) {
            return response()->json(['message' => 'No categories found for this department.'], 404);
        }

        return response()->json($categories, 200);
    }
    public function getByParentId($parentId)
    {
        // Fetch categories where parent_category_id matches the given ID
        $categories = Category::where('parent_category_id', $parentId)->get();

        if ($categories->isEmpty()) {
            return response()->json(['message' => 'No Subcategories found for this parent category.'], 404);
        }

        return response()->json($categories, 200);
    }
    public function getByParentAndDepartment($parentId, $departmentId)
    {
        // Fetch categories where parent_category_id and department_id match the given IDs
        $categories = Category::where('parent_category_id', $parentId)
            ->where('department_id', $departmentId)
            ->get();

        if ($categories->isEmpty()) {
            return response()->json(['message' => 'No categories found for this parent category and department.'], 404);
        }

        return response()->json($categories, 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
        $category = Category::find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}
