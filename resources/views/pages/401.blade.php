@extends('layouts.error')

@section('title', 'Sesión requerida')
@section('code', '401')
@section('message', 'Tienes que iniciar sesión para entrar aquí.')
@section('detail', 'Si ya habías entrado, puede que la sesión se haya cerrado.')
