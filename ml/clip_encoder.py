
from pathlib import Path

import torch
import open_clip
import numpy as np

from PIL import Image, ImageOps


# Project configuration
BASE_DIR = Path(__file__).resolve().parent.parent

CACHE_DIR = BASE_DIR / "model_cache"

MODEL_NAME = "ViT-B-32-quickgelu"
PRETRAINED = "openai"

DEVICE = "cpu"

EMBEDDING_DIMENSION = 512


class CLIPEncoder:

    def __init__(self):

        CACHE_DIR.mkdir(
            parents=True,
            exist_ok=True
        )

        torch.set_num_threads(2)

        self.device = DEVICE

        print("Loading FindWear CLIP encoder...")

        self.model, _, self.preprocess = (
            open_clip.create_model_and_transforms(
                MODEL_NAME,
                pretrained=PRETRAINED,
                device=self.device,
                cache_dir=str(CACHE_DIR)
            )
        )

        self.model.eval()

        print("CLIP encoder ready.")


    def encode_image(self, image_path):

        image_path = Path(image_path)

        if not image_path.is_file():

            raise FileNotFoundError(
                f"Image not found: {image_path}"
            )

        # Load and validate image
        with Image.open(image_path) as source:

            if (
                source.width > 4096
                or source.height > 4096
            ):

                raise ValueError(
                    "Image dimensions exceed allowed limits."
                )

            image = ImageOps.exif_transpose(
                source
            ).convert("RGB")

        # Apply CLIP preprocessing
        image_tensor = (
            self.preprocess(image)
            .unsqueeze(0)
            .to(self.device)
        )

        # Extract image features
        with torch.inference_mode():

            embedding = self.model.encode_image(
                image_tensor
            )

            # L2 normalization
            embedding = (
                torch.nn.functional.normalize(
                    embedding,
                    p=2,
                    dim=-1
                )
            )

        # Convert to a one-dimensional NumPy array
        vector = (
            embedding
            .squeeze(0)
            .cpu()
            .numpy()
            .astype(np.float32)
        )

        # Validate output
        if vector.shape != (EMBEDDING_DIMENSION,):

            raise ValueError(
                "Unexpected embedding dimensions."
            )

        if not np.all(np.isfinite(vector)):

            raise ValueError(
                "Invalid embedding values."
            )

        return vector


# Test the reusable encoder
if __name__ == "__main__":

    image_directory = (
        BASE_DIR / "uploads" / "products"
    )

    images = sorted(
        image_directory.glob("*.jpg")
    )

    if not images:

        raise SystemExit(
            "No product photographs found."
        )

    encoder = CLIPEncoder()

    vector = encoder.encode_image(images[0])

    print("\nImage:", images[0].name)

    print("Vector shape:", vector.shape)

    print("Data type:", vector.dtype)

    print("Vector norm:", np.linalg.norm(vector))

    print("\nFirst 10 values:")
    print(vector[:10])

    print("\nREUSABLE CLIP ENCODER TEST PASSED")
