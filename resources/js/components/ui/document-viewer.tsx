import {
    ChevronLeft,
    ChevronRight,
    Download,
    FileText,
    RotateCw,
    ZoomIn,
    ZoomOut,
} from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';

/** One file the viewer can show. */
export type ViewerFile = {
    id: number | string;
    name: string;
    mime: string;
    /** The address of the inline copy; `null` when the browser cannot show this type. */
    viewUrl: string | null;
    /** The address that downloads the file. */
    downloadUrl: string;
};

const ZOOM_STEP = 0.25;
const ZOOM_MIN = 0.25;
const ZOOM_MAX = 4;

/**
 * The application's document viewer (owner, 2026-12-23): a large modal over the
 * page that shows one file of a list, with Previous / Next across the list and a
 * Download button. It is general — it takes only `{url, name, mime}` per file — so
 * the next module with attachments reuses it; tender documents are its first user.
 *
 * - **An image** is fitted to the window, and can be zoomed (25 % steps, back to
 *   fit) and rotated a quarter turn — scanned papers often come sideways.
 * - **A PDF** is the browser's own viewer in a frame: zoom, page navigation,
 *   search and print come with it, and no dependency is added.
 * - **Anything else** (a DOCX) has no preview: a panel says so and offers the
 *   download.
 *
 * It is a modal like any other (ARCHITECTURE.md §8.7): no backdrop or Escape
 * dismissal, the X is always there. `DialogContent` mounts its children only
 * while open, so reopening starts at the file asked for, fitted and unrotated.
 */
export default function DocumentViewer({
    files,
    openId,
    onClose,
}: {
    files: ViewerFile[];
    /** The id of the file to show, or `null` while the viewer is closed. */
    openId: number | string | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={openId !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <DialogContent
                className="h-[calc(100vh-2rem)] w-[min(96vw,80rem)] max-w-none grid-rows-[auto_minmax(0,1fr)]"
                data-test="document-viewer"
            >
                {openId !== null && (
                    <ViewerBody files={files} startId={openId} />
                )}
            </DialogContent>
        </Dialog>
    );
}

function ViewerBody({
    files,
    startId,
}: {
    files: ViewerFile[];
    startId: number | string;
}) {
    const [currentId, setCurrentId] = useState(startId);

    const position = Math.max(
        0,
        files.findIndex((file) => file.id === currentId),
    );
    const file = files[position];

    if (file === undefined) {
        return null;
    }

    const go = (offset: number) => {
        const next = files[position + offset];

        if (next !== undefined) {
            setCurrentId(next.id);
        }
    };

    return (
        <>
            <div className="flex flex-wrap items-center gap-2 pr-10">
                <div className="min-w-0 flex-1">
                    <DialogTitle className="truncate" title={file.name}>
                        {file.name}
                    </DialogTitle>
                    <DialogDescription>
                        File {position + 1} of {files.length}
                    </DialogDescription>
                </div>

                <Button
                    variant="outline"
                    size="icon"
                    aria-label="Previous file"
                    disabled={position === 0}
                    onClick={() => go(-1)}
                    data-test="viewer-previous"
                >
                    <ChevronLeft />
                </Button>
                <Button
                    variant="outline"
                    size="icon"
                    aria-label="Next file"
                    disabled={position === files.length - 1}
                    onClick={() => go(1)}
                    data-test="viewer-next"
                >
                    <ChevronRight />
                </Button>
                <Button variant="outline" asChild>
                    <a href={file.downloadUrl} data-test="viewer-download">
                        <Download /> Download
                    </a>
                </Button>
            </div>

            {/* Keyed by file, so each starts fitted and unrotated. */}
            <Stage key={file.id} file={file} />
        </>
    );
}

function Stage({ file }: { file: ViewerFile }) {
    if (file.viewUrl === null) {
        return <NoPreview file={file} />;
    }

    if (file.mime === 'application/pdf') {
        return (
            <iframe
                src={file.viewUrl}
                title={file.name}
                // No `sandbox` attribute: Chrome will not start its PDF
                // reader in a sandboxed frame. The response's own CSP and
                // `nosniff` are what keep the file from running anything.
                className="size-full rounded-box border border-base-300 bg-base-200"
                data-test="viewer-pdf"
            />
        );
    }

    return <ImageStage url={file.viewUrl} name={file.name} />;
}

function ImageStage({ url, name }: { url: string; name: string }) {
    const [zoom, setZoom] = useState(1);
    const [turns, setTurns] = useState(0);

    const sideways = turns % 2 !== 0;

    return (
        <div className="grid min-h-0 grid-rows-[auto_minmax(0,1fr)] gap-2">
            <div className="flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Zoom out"
                    disabled={zoom <= ZOOM_MIN}
                    onClick={() => setZoom((value) => value - ZOOM_STEP)}
                    data-test="viewer-zoom-out"
                >
                    <ZoomOut />
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    aria-label="Fit to window"
                    onClick={() => setZoom(1)}
                    data-test="viewer-fit"
                >
                    {Math.round(zoom * 100)}%
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Zoom in"
                    disabled={zoom >= ZOOM_MAX}
                    onClick={() => setZoom((value) => value + ZOOM_STEP)}
                    data-test="viewer-zoom-in"
                >
                    <ZoomIn />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Rotate a quarter turn"
                    onClick={() => setTurns((value) => value + 1)}
                    data-test="viewer-rotate"
                >
                    <RotateCw />
                </Button>
            </div>

            <div className="grid min-h-0 place-items-center overflow-auto rounded-box border border-base-300 bg-base-200 p-2">
                <img
                    src={url}
                    alt={name}
                    draggable={false}
                    style={{
                        transform: `rotate(${turns * 90}deg) scale(${zoom})`,
                        // Fitted: a sideways image is limited by the other
                        // axis, or its turned corners spill out of the stage.
                        maxWidth: sideways ? '70vh' : '100%',
                        maxHeight: sideways ? '70vw' : '100%',
                    }}
                    className="object-contain transition-transform"
                    data-test="viewer-image"
                />
            </div>
        </div>
    );
}

function NoPreview({ file }: { file: ViewerFile }) {
    return (
        <div
            className="grid place-items-center rounded-box border border-dashed border-base-300 bg-base-200 p-8 text-center"
            data-test="viewer-no-preview"
        >
            <div className="space-y-3">
                <FileText className="mx-auto size-12 text-base-content/50" />
                <p className="font-medium">Preview not available</p>
                <p className="max-w-sm text-sm text-base-content/70">
                    A browser cannot show this type of file. Download it to open
                    it in the program that made it.
                </p>
                <Button asChild>
                    <a href={file.downloadUrl}>
                        <Download /> Download
                    </a>
                </Button>
            </div>
        </div>
    );
}
