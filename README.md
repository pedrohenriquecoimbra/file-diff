# File Diff Service

A web-based file comparison tool that allows users to upload two files and view their differences using git diff.

## Features

- **Drag & Drop Interface**: Intuitive split-screen interface for uploading files
- **Git Diff Integration**: Uses git diff to show line-by-line differences
- **Syntax Highlighting**: Color-coded display of additions (green) and removals (red)
- **File Type Support**: Supports various text-based file formats
- **Responsive Design**: Modern, mobile-friendly interface

## Supported File Types

- Text files (.txt)
- Configuration files (.conf, .cfg, .ini)
- Data files (.csv, .json, .xml)
- Documentation (.md)
- Log files (.log)
- YAML files (.yml, .yaml)

## Usage

1. Start the service using Docker Compose:
   ```bash
   docker-compose --profile debug up file-diff
   ```

2. Access the web interface at:
   ```
   http://127.0.0.1:8081
   ```

3. Drag and drop two files into the respective panels or click to browse

4. Click "Compare Files" to view the differences

## Architecture

- **Frontend**: HTML5, CSS3, JavaScript with drag-and-drop API
- **Backend**: PHP with file upload handling
- **Diff Engine**: Git diff for reliable file comparison
- **Web Server**: Nginx with PHP-FPM

## Configuration

The service runs on port 8081 by default. This can be changed by modifying the `FILE_DIFF_PORT` environment variable in the `.env` file.

## Security

- Files are processed in temporary directories
- Automatic cleanup of uploaded files
- Input validation and sanitization
- CORS headers for API access

## Development

To build the Docker image locally:

```bash
cd services/external/file-diff
docker build -t file-diff .
```

## Integration

This service is integrated into the main observatoire-des-flux ecosystem and can be started alongside other debug services using the `debug` profile.
