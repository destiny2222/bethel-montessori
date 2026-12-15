@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        <div class="mb-4">
            <h3 class="fw-normal text-dark mb-0" style="font-size: 1.65rem;">Send Email to users</h3>
        </div>

        @include('partials.message')

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 p-md-5">
                <form action="{{ route('admin.email-services.send') }}" method="POST" id="emailServicesForm">
                    @csrf

                    {{-- Category (All Users or a Specific User by Name / Email) --}}
                    @php
                        $selectedCategory = (string) old('category', $preselectedUserId ?: 'all');
                    @endphp
                    <div class="mb-4">
                        <label for="categorySelect" class="form-label text-dark fw-normal mb-2">Category</label>
                        <select name="category" id="categorySelect" class="form-select py-2 @error('category') is-invalid @enderror">
                            <option value="all" {{ $selectedCategory === 'all' ? 'selected' : '' }}>
                                All Users
                            </option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ $selectedCategory === (string) $u->id ? 'selected' : '' }}>
                                    {{ $u->name }} ({{ $u->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Greeting / Title --}}
                    <div class="mb-4">
                        <label class="form-label text-dark fw-normal mb-2">Greeting/Title</label>
                        <div class="input-group">
                            <input type="text"
                                   name="greeting"
                                   class="form-control py-2 @error('greeting') is-invalid @enderror"
                                   value="{{ old('greeting', 'Hello') }}"
                                   placeholder="Hello">
                            <input type="text"
                                   name="title"
                                   class="form-control py-2 @error('title') is-invalid @enderror"
                                   value="{{ old('title') }}"
                                   placeholder="New Notification">
                        </div>
                        @error('greeting')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('title')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Subject --}}
                    <div class="mb-4">
                        <label for="subjectInput" class="form-label text-dark fw-normal mb-2">Subject</label>
                        <input type="text"
                               name="subject"
                               id="subjectInput"
                               class="form-control py-2 @error('subject') is-invalid @enderror"
                               value="{{ old('subject') }}"
                               placeholder="Subject"
                               required>
                        @error('subject')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Message (Rich Text Editor) --}}
                    <div class="mb-4">
                        <label for="emailMessageEditor" class="form-label text-dark fw-normal mb-2 d-none">Message</label>
                        <textarea name="message"
                                  id="emailMessageEditor"
                                  rows="10"
                                  class="form-control @error('message') is-invalid @enderror"
                                  placeholder="Write your message here..."
                                  required>{{ old('message') }}</textarea>
                        @error('message')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-medium" style="background-color: #5d69e3; border-color: #5d69e3;">
                            Send
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.ckeditor.com/4.22.1/standard/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof CKEDITOR !== 'undefined') {
                CKEDITOR.replace('emailMessageEditor', {
                    height: 240,
                    versionCheck: false,
                    removeButtons: 'About'
                });
            }
        });
    </script>
@endsection
