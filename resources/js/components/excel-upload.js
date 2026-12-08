export default function excelUpload() {
    return {
        fileName: "",

        selectFile(event) {
            this.fileName = event.target.files[0]?.name || "";
        },

        clearFile() {
            this.$refs.excelFile.value = "";
            this.fileName = "";
        },
    };
}
