/** A decision the server refused (a passed deadline, a stale request, a wrong code), announced inside its window. */
export function DialogError({ message }: { message: string | undefined }) {
    if (message === undefined) {
        return null;
    }

    return (
        <p role="alert" className="text-sm text-destructive-subtle-foreground">
            {message}
        </p>
    );
}
