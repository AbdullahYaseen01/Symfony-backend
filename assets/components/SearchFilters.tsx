import React, { useEffect, useState } from 'react';
import api from '../services/api';

export type NoteStatus = 'new' | 'todo' | 'done' | '';

interface SearchFiltersProps {
    search: string;
    status: NoteStatus;
    category: string;
    onChange: (filters: { search: string; status: NoteStatus; category: string }) => void;
}

const SearchFilters: React.FC<SearchFiltersProps> = ({ search, status, category, onChange }) => {
    const [categories, setCategories] = useState<string[]>([]);

    useEffect(() => {
        api.get<string[]>('/notes/categories')
            .then((response) => setCategories(response.data))
            .catch(() => {
                // ignore errors for categories
            });
    }, []);

    return (
        <div className="search-filters">
            <input
                type="text"
                placeholder="Search title or content..."
                value={search}
                onChange={(e) => onChange({ search: e.target.value, status, category })}
            />

            <select
                value={status}
                onChange={(e) => onChange({ search, status: e.target.value as NoteStatus, category })}
            >
                <option value="">All statuses</option>
                <option value="new">New</option>
                <option value="todo">To do</option>
                <option value="done">Done</option>
            </select>

            <select
                value={category}
                onChange={(e) => onChange({ search, status, category: e.target.value })}
            >
                <option value="">All categories</option>
                {categories.map((cat) => (
                    <option key={cat} value={cat}>
                        {cat}
                    </option>
                ))}
            </select>
        </div>
    );
};

export default SearchFilters;

