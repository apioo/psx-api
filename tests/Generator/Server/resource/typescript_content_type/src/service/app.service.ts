/**
 * app.service was scaffolded by SDKgen, add your business logic to the methods.
 * A regeneration must not overwrite this file.
 * {@link https://sdkgen.app}
 */

import { Injectable, NotImplementedException } from '@nestjs/common';

@Injectable()
export class AppService {
  /**
   * POST /binary
   */
  async binary(body: Buffer): Promise<Buffer> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /form
   */
  async form(body: Record<string, string>): Promise<Record<string, string>> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /json
   */
  async json(body: unknown): Promise<unknown> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /multipart
   */
  async multipart(files: Express.Multer.File[], fields: Record<string, string>): Promise<FormData> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /text
   */
  async text(body: string): Promise<string> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }

  /**
   * POST /xml
   */
  async xml(body: string): Promise<string> {
    // @TODO implement business logic
    throw new NotImplementedException();
  }
}
