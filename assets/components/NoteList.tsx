import React from 'react';
import NoteItem, { NoteDto } from './NoteItem';

interface NoteListProps {
    notes: NoteDto[];
    onDelete: (note: NoteDto) => void;
}

const NoteList: React.FC<NoteListProps> = ({ notes, onDelete }) => {
    if (notes.length === 0) {
        return <p className="note-list-empty">No notes yet. Create one to get started.</p>;
    }

    return (
        <div className="note-list">
            {notes.map((note) => (
                <NoteItem key={note.id} note={note} onDelete={onDelete} />
            ))}
        </div>
    );
};

export default NoteList;

