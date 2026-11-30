export interface LibraryFolder {
    id: string;
    name: string;
    count: number;
}

export interface LibraryMedia {
    id: string;
    url: string;
    type: 'image' | 'video' | 'document';
    mime_type: string;
    name: string;
    size: number;
    alt_text: string | null;
    width: number | null;
    height: number | null;
    folder_id: string | null;
    favorite: boolean;
    created_at: string | null;
    usage: { posts: number; status: string } | null;
}

export interface MediaLibraryPageProps {
    folders: LibraryFolder[];
    hasData: boolean;
    media: { data: LibraryMedia[] };
    filters: { folder: string | null; q: string | null; sort: string };
}
