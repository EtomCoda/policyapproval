<?php

namespace App\Http\Controllers;

use App\Models\DocRoomStatus;
use Illuminate\Http\Request;

class DocRoomStatusController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return response()->json(DocRoomStatus::all());
    }
}
