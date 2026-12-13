
<x-layouts.app title="Courses">

    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}" class="btn">
        Create Course
    </a>

    <div class="form-group">
        <label for="course-search">Search Courses</label>

        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
        >
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>

                    <td>
                        <a href="{{ route('courses.show', $course) }}">
                            View
                        </a>

                        <a href="{{ route('courses.edit', $course) }}">
                            Edit
                        </a>

                        <x-delete-form
                            :action="route('courses.destroy', $course)"
                        />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');

        // Store the current AbortController.
        let searchController;

        // Search courses using the supplied search term.
        async function searchCourses(search) {

            // Cancel the previous request if one exists.
            if (searchController) {
                searchController.abort();
            }

            // Create a new AbortController.
            searchController = new AbortController();

            // Build URLSearchParams with the search term.
            const params = new URLSearchParams({
                search: search
            });

            try {

                // Send a Fetch request to Laravel.
                const response = await fetch(
                    `{{ route('courses.search') }}?${params.toString()}`,
                    {
                        headers: {
                            'Accept': 'application/json'
                        },

                        // Pass the AbortController signal.
                        signal: searchController.signal
                    }
                );

                // Check whether the response was successful.
                if (!response.ok) {
                    throw new Error(
                        `Server error: ${response.status} ${response.statusText}`
                    );
                }

                // Convert the response into JSON.
                const courses = await response.json();

                // Update the table with matching courses.
                if (courses.length === 0) {
                    courseResults.innerHTML = `
                        <tr>
                            <td colspan="7">No courses found.</td>
                        </tr>
                    `;
                } else {
                    courseResults.innerHTML = courses
                        .map(course => buildTableRow(course))
                        .join('');
                }

            } catch (error) {

                // Ignore errors caused by cancelling a request.
                if (error.name === 'AbortError') {
                    return;
                }

                // Display network or server errors.
                console.error('Search failed:', error);

                courseResults.innerHTML = `
                    <tr>
                        <td colspan="7">
                            Unable to load courses. Please try again.
                        </td>
                    </tr>
                `;
            }
        }

        // Listen for changes in the search input.
        let searchTimeout;

        searchInput.addEventListener('input', function() {

            // Clear a previous timeout.
            clearTimeout(searchTimeout);

            // Wait 500 milliseconds before searching.
            searchTimeout = setTimeout(function() {
                searchCourses(searchInput.value);
            }, 500);

        });

        // Build a table row for each course.
        function buildTableRow(course) {

            const csrfToken = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content');

            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${escapeHTML(course.name)}</td>
                    <td>${course.duration} weeks</td>
                    <td>Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHTML(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>

                        <form
                            action="/courses/${course.id}"
                            method="POST"
                            class="inlineform"
                            onsubmit="return confirm('Are you sure you want to delete this record?')"
                        >
                            <input type="hidden" name="_token" value="${csrfToken || ''}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        // Escape HTML characters in course text.
        function escapeHTML(value) {
            return String(value ?? '').replace(/[&<>"']/g, function(char) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char];
            });
        }
    </script>

</x-layouts.app>